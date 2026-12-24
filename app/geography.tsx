import { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import vtsApi, { lastResponseWasStale } from '../src/api/vts';

type Scope = 'state' | 'lga' | 'ward' | 'polling-unit';
type Item = { id: number; name: string; code?: string };
type Level = { scope: Scope; label: string; items: Item[] };

const SCOPE_PATH: Record<Scope, (id: number) => Promise<Item[]>> = {
  state: async () => vtsApi.states(),
  lga: async (id) => vtsApi.lgas(id),
  ward: async (id) => vtsApi.wards(id),
  'polling-unit': async () => [],
};

export default function GeographyScreen() {
  const [years, setYears] = useState<number[]>([]);
  const [year, setYear] = useState<number | undefined>();
  const [level, setLevel] = useState<Level>({ scope: 'state', label: 'States', items: [] });
  const [selected, setSelected] = useState<Item | null>(null);
  const [stat, setStat] = useState<any>(null);
  const [national, setNational] = useState<any>(null);
  const [historical, setHistorical] = useState<any>(null);
  const [comparison, setComparison] = useState<any>(null);
  const [demographics, setDemographics] = useState<any>(null);
  const [stateRanking, setStateRanking] = useState<any>(null);
  const [stale, setStale] = useState(false);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        const boot = await vtsApi.bootstrap();
        if (!active) return;
        const list: number[] = boot.years || [];
        setYears(list);
        setYear(list[0]);
        setLevel({ scope: 'state', label: 'States', items: boot.states || [] });
        if (list[0]) {
          try { setNational(await vtsApi.national(list[0])); } catch { setNational(null); }
          try { setHistorical(await vtsApi.historicalGeography(list[0])); } catch { setHistorical(null); }
        } else {
          try { setHistorical(await vtsApi.historicalGeography()); } catch { setHistorical(null); }
        }
        try { setComparison(await vtsApi.comparison(2023, 2027)); } catch { setComparison(null); }
        try { setDemographics(await vtsApi.demographics(list[0] || 2027)); } catch { setDemographics(null); }
        try { setStateRanking(await vtsApi.stateAnalytics(list[0] || 2027, 2023)); } catch { setStateRanking(null); }
      } catch (e: any) {
        if (active) setError(e?.message || 'Could not load VTS geography.');
      } finally {
        if (active) {
          setStale(lastResponseWasStale());
          setLoading(false);
        }
      }
    })();
    return () => { active = false; };
  }, []);

  async function loadStat(scope: Scope, id: number) {
    try {
      setBusy(true);
      const data = await vtsApi.stats(scope, id, year);
      setStat(data);
      setError('');
    } catch (e: any) {
      setError(e?.message || 'Could not load INEC statistics.');
      setStat(null);
    } finally {
      setStale(lastResponseWasStale());
      setBusy(false);
    }
  }

  async function selectYear(y: number) {
    setYear(y);
    setStat(null);
    try { setNational(await vtsApi.national(y)); } catch { setNational(null); }
    try { setHistorical(await vtsApi.historicalGeography(y)); } catch { setHistorical(null); }
    setStale(lastResponseWasStale());
  }

  async function openItem(item: Item) {
    setSelected(item);
    await loadStat(level.scope, item.id);
    if (level.scope === 'state') {
      const items = await SCOPE_PATH.lga(item.id);
      setLevel({ scope: 'lga', label: `LGAs — ${item.name}`, items });
    } else if (level.scope === 'lga') {
      const items = await SCOPE_PATH.ward(item.id);
      setLevel({ scope: 'ward', label: `Wards — ${item.name}`, items });
    } else if (level.scope === 'ward') {
      const items = await vtsApi.pollingUnits(item.id);
      setLevel({ scope: 'polling-unit', label: `Polling units — ${item.name}`, items });
    }
  }

  function backToStates() {
    setLevel({ scope: 'state', label: 'States', items: [] });
    setSelected(null);
    setStat(null);
    vtsApi.states().then((items) => setLevel({ scope: 'state', label: 'States', items })).catch(() => undefined);
  }

  if (loading) {
    return <View style={styles.center}><ActivityIndicator /></View>;
  }

  const coverage = stat?.coverage || {};
  const voters = stat?.registered_voters;

  return (
    <ScrollView style={styles.screen} contentContainerStyle={styles.content}>
      <Text style={styles.title}>Geography & INEC voters</Text>
      <Text style={styles.note}>
        Read-only. INEC figures appear only when an official source is verified.
        Coverage means VTS record coverage vs official INEC registered voters —
        not turnout, support or participation.
      </Text>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.years}>
        {years.length === 0 && <Text style={styles.muted}>No imported election years yet.</Text>}
        {years.map((y) => (
          <Pressable
            key={y}
            onPress={() => { void selectYear(y); }}
            style={[styles.chip, year === y && styles.chipActive]}>
            <Text style={[styles.chipText, year === y && styles.chipTextActive]}>{y}</Text>
          </Pressable>
        ))}
      </ScrollView>

      {stale ? <Text style={styles.warning}>Offline: showing cached verified data.</Text> : null}
      {error ? <Text style={styles.error}>{error}</Text> : null}

      <View style={styles.card}>
        <Text style={styles.cardTitle}>National total{year ? ` (${year})` : ''}</Text>
        <Text style={styles.statValue}>
          {national?.registered_voters === null || national?.registered_voters === undefined
            ? 'Pending verification'
            : Number(national.registered_voters).toLocaleString()}
        </Text>
        <Text style={styles.statLabel}>Status: {national?.status ?? 'no verified data'}</Text>
        {national?.states_with_records !== null && national?.states_with_records !== undefined ? (
          <Text style={styles.muted}>States with records: {national.states_with_records} / {national.states_expected}</Text>
        ) : null}
        {national?.registered_voters_male !== null && national?.registered_voters_male !== undefined ? (
          <Text style={styles.muted}>
            Male {Number(national.registered_voters_male).toLocaleString()} · Female {Number(national.registered_voters_female).toLocaleString()}
          </Text>
        ) : null}
        {national?.published_polling_units !== null && national?.published_polling_units !== undefined ? (
          <Text style={styles.muted}>Published polling units: {Number(national.published_polling_units).toLocaleString()} (coverage indicator)</Text>
        ) : null}
        {national?.age_18_34 !== null && national?.age_18_34 !== undefined ? (
          <Text style={styles.muted}>Age 18-34: {Number(national.age_18_34).toLocaleString()} · 35-49: {Number(national.age_35_49).toLocaleString()} · 50-69: {Number(national.age_50_69).toLocaleString()} · 70+: {Number(national.age_70_plus).toLocaleString()}</Text>
        ) : null}
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>2023 vs 2027 comparison</Text>
        {!comparison?.national ? (
          <Text style={styles.muted}>Comparison unavailable.</Text>
        ) : (
          <View style={styles.statGrid}>
            <Text style={styles.muted}>2023: {comparison.national.base_registered_voters === null ? 'Pending' : Number(comparison.national.base_registered_voters).toLocaleString()} ({comparison.base?.national_status || 'unknown'})</Text>
            <Text style={styles.muted}>2027: {comparison.national.compare_registered_voters === null ? 'Pending' : Number(comparison.national.compare_registered_voters).toLocaleString()} ({comparison.compare?.national_status || 'unknown'})</Text>
            <Text style={styles.muted}>Difference: {comparison.national.difference === null ? 'Pending' : Number(comparison.national.difference).toLocaleString()} ({comparison.national.percent_change === null ? 'n/a' : `${comparison.national.percent_change}%`})</Text>
            <Text style={styles.muted}>Reported/unverified figures must not be shown as official verified.</Text>
          </View>
        )}
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Demographics{demographics?.election_year ? ` (${demographics.election_year})` : ''}</Text>
        {!demographics ? <Text style={styles.muted}>Demographics unavailable.</Text> : (
          <View style={styles.statGrid}>
            <Text style={styles.muted}>Male: {demographics.gender?.male?.toLocaleString?.() ?? 'Pending'} ({demographics.gender?.male_percent ?? 'n/a'}%)</Text>
            <Text style={styles.muted}>Female: {demographics.gender?.female?.toLocaleString?.() ?? 'Pending'} ({demographics.gender?.female_percent ?? 'n/a'}%)</Text>
            {(demographics.age_groups || []).map((a:any) => <Text key={a.key} style={styles.muted}>{a.label}: {a.count?.toLocaleString?.() ?? 'Pending'} ({a.percent ?? 'n/a'}%)</Text>)}
            <Text style={styles.muted}>{demographics.note}</Text>
          </View>
        )}
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Top states (DB-backed){stateRanking?.election_year ? ` (${stateRanking.election_year})` : ''}</Text>
        {!stateRanking?.rows?.length ? <Text style={styles.muted}>No state ranking available.</Text> : (
          <View style={styles.statGrid}>
            {stateRanking.rows.slice(0,10).map((r:any) => (
              <Text key={r.state_id} style={styles.muted}>{r.rank}. {r.state} - {r.registered_voters?.toLocaleString?.() ?? 'Pending'} ({r.verification_status})</Text>
            ))}
            <Text style={styles.muted}>Pending/unverified rows are labeled; not official verified.</Text>
          </View>
        )}
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Official historical geography{historical?.election_year ? ` (${historical.election_year})` : ''}</Text>
        <Text style={styles.muted}>{historical?.coverage_label || 'Official election-year geography register only. Not a voter count.'}</Text>
        {!historical?.available ? (
          <Text style={styles.statLabel}>{historical?.message || 'No official historical geography register imported yet.'}</Text>
        ) : (
          <View style={styles.statGrid}>
            <Text style={styles.statLabel}>Status: {historical.status}</Text>
            <Text style={styles.muted}>PUs: {Number(historical.counts?.polling_unit || 0).toLocaleString()} · Wards: {Number(historical.counts?.ward || 0).toLocaleString()} · LGAs: {Number(historical.counts?.lga || 0).toLocaleString()} · States: {Number(historical.counts?.state || 0).toLocaleString()}</Text>
            <Text style={styles.muted}>Mapped exact PUs: {Number(historical.reconciliation?.register_polling_units_mapped_exact || 0).toLocaleString()} · Unresolved: {Number(historical.reconciliation?.register_polling_units_unresolved || 0).toLocaleString()}</Text>
            <Text style={styles.muted}>VTS-only PU codes: {Number(historical.reconciliation?.vts_only_polling_unit_codes || 0).toLocaleString()} · Unresolved ward groups: {Number(historical.reconciliation?.unresolved_ward_groups_count || 0).toLocaleString()}</Text>
            <Text style={styles.muted}>Mappings needing approval: {Number(historical.requires_approval_total || 0).toLocaleString()}</Text>
          </View>
        )}
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>{selected ? `${selected.name} — INEC data` : 'Select a geography item'}</Text>
        {busy ? <ActivityIndicator size="small" /> : null}
        {stat ? (
          <View style={styles.statGrid}>
            <Text style={styles.statLabel}>Registered voters ({stat.election_year})</Text>
            <Text style={styles.statValue}>
              {voters === null || voters === undefined ? 'Pending verification' : Number(voters).toLocaleString()}
            </Text>
            <Text style={styles.statLabel}>Status: {stat.status}</Text>
            {stat.registered_voters_male !== null && stat.registered_voters_male !== undefined ? (
              <Text style={styles.muted}>
                Male {Number(stat.registered_voters_male).toLocaleString()} · Female {Number(stat.registered_voters_female).toLocaleString()}
              </Text>
            ) : null}
            {stat.published_polling_units !== null && stat.published_polling_units !== undefined ? (
              <Text style={styles.muted}>Published polling units: {Number(stat.published_polling_units).toLocaleString()} (coverage indicator)</Text>
            ) : null}
            <Text style={styles.statLabel}>VTS records: {coverage.vts_record_count ?? stat.vts_record_count ?? 0}</Text>
            <Text style={styles.statLabel}>
              Coverage: {coverage.coverage_percent === null || coverage.coverage_percent === undefined
                ? 'pending'
                : `${Number(coverage.coverage_percent).toFixed(1)}%`}
            </Text>
            {stat.source?.source_name ? (
              <Text style={styles.muted}>Source: {stat.source.source_name}</Text>
            ) : null}
          </View>
        ) : null}
      </View>

      <View style={styles.row}>
        <Text style={styles.levelTitle}>{level.label}</Text>
        {level.scope !== 'state' ? (
          <Pressable onPress={backToStates} style={styles.back}><Text style={styles.backText}>States</Text></Pressable>
        ) : null}
      </View>

      <FlatList
        data={level.items}
        keyExtractor={(item) => String(item.id)}
        scrollEnabled={false}
        renderItem={({ item }) => (
          <Pressable onPress={() => openItem(item)} style={styles.rowItem}>
            <View>
              <Text style={styles.itemName}>{item.name}</Text>
              {item.code ? <Text style={styles.muted}>{item.code}</Text> : null}
            </View>
            <Text style={styles.chevron}>›</Text>
          </Pressable>
        )}
        ListEmptyComponent={<Text style={styles.muted}>No items available.</Text>}
      />
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: '#f5f7fa' },
  content: { padding: 16, paddingBottom: 40 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  title: { fontSize: 20, fontWeight: '700', marginBottom: 6, color: '#152238' },
  note: { fontSize: 12, color: '#5b6779', lineHeight: 18, marginBottom: 12 },
  years: { flexDirection: 'row', marginBottom: 12 },
  chip: { paddingHorizontal: 12, paddingVertical: 6, borderRadius: 16, backgroundColor: '#e4e9f0', marginRight: 8 },
  chipActive: { backgroundColor: '#215a9b' },
  chipText: { color: '#334155', fontSize: 12, fontWeight: '600' },
  chipTextActive: { color: '#ffffff' },
  card: { backgroundColor: '#ffffff', borderRadius: 10, padding: 14, marginBottom: 16 },
  cardTitle: { fontWeight: '700', marginBottom: 8, color: '#152238' },
  statGrid: { gap: 4 },
  statLabel: { color: '#475569', fontSize: 13 },
  statValue: { color: '#0f5132', fontSize: 20, fontWeight: '700', marginBottom: 4 },
  muted: { color: '#64748b', fontSize: 11 },
  error: { color: '#b42318', fontSize: 12, marginBottom: 8 },
  warning: { color: '#8a5a00', backgroundColor: '#fff4d6', borderRadius: 8, padding: 8, fontSize: 12, marginBottom: 8 },
  row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 8 },
  levelTitle: { fontSize: 15, fontWeight: '700', color: '#152238' },
  back: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 6, backgroundColor: '#e4e9f0' },
  backText: { fontSize: 12, color: '#215a9b', fontWeight: '600' },
  rowItem: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', backgroundColor: '#ffffff', padding: 12, borderRadius: 8, marginBottom: 6 },
  itemName: { fontSize: 14, fontWeight: '600', color: '#1f2937' },
  chevron: { fontSize: 20, color: '#94a3b8' },
});
