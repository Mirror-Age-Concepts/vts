MIRROR AGE CONCEPTS
VTS — VOTER/SUPPORTER TRACKING & CAMPAIGN FIELD MANAGEMENT SYSTEM
Development Workflow, Modules, Requirements & Implementation Steps

1. PROJECT AIM
The aim of the VTS is to develop a secure, centralized digital campaign-management and field-operations platform that enables an individual aspirant and authorized campaign personnel to organize campaign contacts, coordinate field agents, manage canvassing and follow-ups, organize activities geographically, monitor campaign operations, and generate actionable reports.
The system will function primarily as a Campaign CRM + Field Operations + Campaign Intelligence Platform.
The core operational cycle will be:
> Register → Organize → Assign → Contact → Follow Up → Analyze → Coordinate → Report

2. PROJECT OBJECTIVES
The system shall be developed to achieve the following objectives:
1. Centralize campaign supporter/contact information.
2. Provide controlled and authorized supporter/contact search.
3. Generate a unique identifier for each campaign contact.
4. Organize campaign contacts according to geographic areas.
5. Manage campaign coordinators and field agents.
6. Assign field personnel to specific geographic areas.
7. Record canvassing and campaign interactions.
8. Manage follow-up activities.
9. Monitor campaign field activities.
10. Provide campaign dashboards and analytics.
11. Generate campaign and operational reports.
12. Support approved communication channels.
13. Manage campaign events.
14. Support election-period field coordination.
15. Record and manage field incidents.
16. Provide GPS functionality for authorized field activities.
17. Support offline field data collection.
18. Maintain audit trails.
19. Protect personal information through appropriate security and privacy controls.
20. Provide a scalable architecture for future expansion.

3. HIGH-LEVEL SYSTEM WORKFLOW
ASPIRANT
│
▼
CAMPAIGN CREATION
│
▼
CAMPAIGN TEAM SETUP
│
▼
GEOGRAPHIC STRUCTURE
│
┌────────────┴────────────┐
▼                         ▼
COORDINATORS              FIELD AGENTS
│                         │
└────────────┬────────────┘
▼
CONTACT REGISTRATION
│
▼
DATA VALIDATION
│
▼
SUPPORTER/CONTACT CRM
│
▼
ASSIGNMENT
│
▼
CANVASSING
│
▼
CONTACT OUTCOME
│
┌─────────┴─────────┐
▼                   ▼
NO FOLLOW-UP        FOLLOW-UP
│                   │
│                   ▼
CREATION│              	TASK
│                   │
│                   ▼
│              AGENT ACTION
│                   │
└─────────┬─────────┘
▼
DATA ANALYTICS
│
▼
DASHBOARD
│
▼
REPORTS
│
▼
CAMPAIGN COMMAND CENTRE


4. SYSTEM ARCHITECTURE WORKFLOW
The platform should be designed using a layered architecture:
┌─────────────────────────────────────┐
│       WEB ADMINISTRATION PORTAL     │
└──────────────────┬──────────────────┘
│
▼
┌─────────────────────────────────────┐
│          REST API / BACKEND         │
└──────────────────┬──────────────────┘
│
┌───────────┼────────────┐
▼           ▼            ▼
DATABASE     STORAGE      SERVICES
│
▼
┌──────────────────────┐
│ MOBILE FIELD APP     │
└──────────────────────┘

Main layers
1. Presentation layer
2. API/backend layer
3. Business logic layer
4. Database layer
5. Authentication/security layer
6. Integration layer
7. Reporting/analytics layer
8. Mobile/offline synchronization layer

5. MODULE STRUCTURE
The VTS should be divided into the following major modules.
MODULE 1 — AUTHENTICATION & SECURITY

Purpose
Control access to the system.

Features
Login
Logout
Password management
Password reset
Two-factor authentication for privileged users
Session management
Account lockout
Device/session management
Access logs

Development steps
1. Create users table.
2. Create authentication API.
3. Implement password hashing.
4. Implement login.
5. Implement session/token management.
6. Implement password reset.
7. Implement account security.
8. Implement authentication logs.

6. MODULE 2 — USER & ROLE MANAGEMENT

Purpose
Manage all personnel who will use the VTS.

User categories
Super Administrator
Campaign Director
Data Manager
LGA Coordinator
Ward Coordinator
Field Agent
Communications Officer
Event Manager
Election Operations Officer
Auditor

Features
Create user
Edit user
Activate/deactivate
Assign role
Assign geographical responsibility
Reset password
View activity
Revoke access

Development workflow
Create User
↓
Select Role
↓
Assign Permission
↓
Assign Geographic Area
↓
Activate Account
↓
User Login
↓
System Applies Permissions

7. MODULE 3 — ASPIRANT MANAGEMENT
Purpose
Create the profile of the individual aspirant.

Requirements
Full name
Profile photograph
Biography
Political position being contested
Constituency
Campaign slogan
Campaign logo/branding
Contact information
Campaign social links where applicable

Functions
Create aspirant
Update aspirant
Upload profile
Configure campaign identity

8. MODULE 4 — CAMPAIGN MANAGEMENT
Purpose
Create and manage the actual campaign.

Features
Campaign name
Election type
Position
Campaign start date
Campaign end date
Campaign areas
Campaign team
Campaign activities
Campaign status

Workflow
Create Campaign
↓
Select Aspirant
↓
Define Election/Position
↓
Define Campaign Area
↓
Create Campaign Team
↓
Activate Campaign

9. MODULE 5 — GEOGRAPHIC MANAGEMENT
This module provides the geographic structure of the campaign.

Structure
STATE
↓
LGA
↓
WARD
↓
POLLING UNIT
↓
CAMPAIGN AREA

Features
State management
LGA management
Ward management
Polling-unit management
Geographic assignment
Map visualization
Area statistics

Requirements
The system should support importing an approved geographic dataset rather than requiring administrators to manually create every location.

10. MODULE 6 — SUPPORTER/CONTACT CRM
This is one of the core modules of the VTS.

Purpose
Create a centralized database of campaign contacts who have been lawfully obtained or voluntarily registered.

Possible fields
Identification
Supporter ID
Full name
Phone number
Email
Optional campaign reference

Geographic information
State
LGA
Ward
Polling Unit
Campaign area

Campaign information
Registration date
Registration source
Assigned agent
Contact status
Follow-up status
Communication preference

Core functions
Register contact
Search contact
View contact
Edit contact
Deactivate contact
Assign agent
Record contact history
Record follow-up
View activity history

11. SUPPORTER SEARCH WORKFLOW
The primary search mechanism should be based on campaign-held identifiers.

Agent Login
     ↓
Supporter Search
     ↓
Enter Phone / Supporter ID / Name
     ↓
Search Central Database
     ↓
Record Found?
   /       \
 YES       NO
  │         │
  ▼         ▼
Profile   New Registration
  │         │
  └────┬────┘
       ▼
 Contact Activity


Important design principle
The application should not automatically use a person's phone number, face or NIN to retrieve a private address from an unauthorized external database.

Where geographic information is available, it should come from an authorized campaign dataset or information voluntarily supplied by the contact.

12. MODULE 7 — FIELD AGENT MANAGEMENT

Purpose
Manage people conducting field activities.

Features
Agent registration
Agent verification
Agent ID
Phone
Assigned LGA
Assigned Ward
Assigned Polling Units
Status
Activity statistics
Task assignment

Workflow
Register Agent
      ↓
Verify Agent
      ↓
Assign Role
      ↓
Assign Geography
      ↓
Activate
      ↓
Agent Logs In
      ↓
Receives Tasks

13. MODULE 8 — CANVASSING MANAGEMENT

Purpose
Record campaign engagement activities.

Features
Contact attempt
Date/time
Agent
Contact
Activity type
Outcome
Notes
Follow-up requirement

Contact outcomes
Successfully contacted
No response
Phone unavailable
Follow-up required
Requested further information
Opted out
Other

Workflow
Agent
 ↓
Assigned Area
 ↓
Select/Search Contact
 ↓
Contact
 ↓
Record Outcome
 ↓
Need Follow-up?
 ↓
YES → Create Follow-up
 ↓
NO → Complete Activity

14. MODULE 9 — FOLLOW-UP MANAGEMENT

Purpose
Ensure campaign contacts requiring further engagement are not forgotten.

Features
Follow-up creation
Agent assignment
Due date
Priority
Reminder
Status
Notes
Completion

Status
Pending
Assigned
In Progress
Completed
Cancelled
Overdue

Workflow
Contact
 ↓
Follow-up Required
 ↓
Create Task
 ↓
Assign Agent
 ↓
Set Date
 ↓
Reminder
 ↓
Agent Performs Follow-up
 ↓
Record Result
 ↓
Close Task

15. MODULE 10 — GPS & FIELD ACTIVITY

Purpose
Use location services to support authorized campaign field operations.

Features
Agent check-in
Field activity start
GPS coordinates
Timestamp
Campaign-area verification
Field activity end
Activity history

Workflow
Agent
 ↓
Start Field Activity
 ↓
GPS Permission
 ↓
Capture Location
 ↓
Perform Activity
 ↓
Record Activity
 ↓
End Activity
 ↓
Synchronize

GPS should primarily track authorized field activities, rather than covertly tracking individual supporters.

16. MODULE 11 — MOBILE APPLICATION
The mobile application will be designed specifically for field personnel.

Main screens
1. Splash
2. Login
3. Dashboard
4. My Area
5. Search Contact
6. Register Contact
7. Contact Profile
8. Canvassing
9. Follow-ups
10. Field Activity
11. Map
12. Notifications
13. Offline Records
14. Synchronization
15. Profile
16. Settings

17. MODULE 12 — OFFLINE MODE

Purpose
Allow field agents to continue working where internet connectivity is poor.

Workflow
Server
 ↓
Download Assigned Records
 ↓
Mobile Local Database
 ↓
Agent Works Offline
 ↓
Record Activity
 ↓
Internet Available
 ↓
Synchronization
 ↓
Validation
 ↓
Central Database

Synchronization must handle
Duplicate records
Conflicting changes
Failed uploads
Deleted records
Invalid data
Partial synchronization

18. MODULE 13 — CAMPAIGN EVENTS

Purpose
Manage campaign activities.

Examples
Community meetings
Town halls
Stakeholder meetings
Volunteer meetings
Training
Campaign office meetings

Features
Create event
Venue
Date/time
Coordinator
Expected attendance
Attendance
Event report

19. MODULE 14 — COMMUNICATION MANAGEMENT
Potential communication channels
SMS
WhatsApp Business
Email
Push notifications

Features
Message templates
Recipient selection
Scheduling
Approval
Delivery status
Communication history
Opt-out management

All communication functions should incorporate appropriate consent/opt-out and provider requirements.

20. MODULE 15 — DATA IMPORT
Supported formats
CSV
XLSX

Import workflow
Upload File
    ↓
Read Headers
    ↓
Map Columns
    ↓
Validate Data
    ↓
Check Duplicates
    ↓
Preview
    ↓
Administrator Approval
    ↓
Import
    ↓
Audit Log

Requirements
The system must record:
Data source
Importer
Date
Number of records
Successful records
Failed records
Duplicate records

21. MODULE 16 — DASHBOARD & ANALYTICS
The dashboard will serve as the campaign command centre.

Key indicators
Total contacts
New contacts
Active agents
Contacts reached
Follow-ups
Completed follow-ups
Campaign activities
Geographic coverage
Events
Field activity

Geographic analytics
State
 ↓
LGA
 ↓
Ward
 ↓
Polling Unit

The dashboard should allow administrators to drill down from a high-level summary to specific campaign areas.

22. MODULE 17 — REPORTING

Reports
Contact reports
Total contacts
New contacts
Contact activity

Agent reports
Agent activity
Contacts handled
Follow-ups
Geographic coverage

Geographic reports
State
LGA
Ward
Polling Unit
Campaign area

Campaign reports
Daily activity
Weekly activity
Campaign growth
Follow-up performance

Reports should support:
On-screen viewing
PDF
Excel/CSV export
Date filtering
Geographic filtering
Agent filtering

23. MODULE 18 — ELECTION FIELD OPERATIONS
This module is for operational coordination during the election period.

Functions
Polling-unit directory
Agent assignment
Agent check-in
Field status
Incident reporting
Escalation
Situation reports

Workflow
Election Day
     ↓
Agent Login
     ↓
Check-In
     ↓
Assigned Polling Unit
     ↓
Submit Field Status
     ↓
Incident?
   /     \
 YES     NO
  │       │
  ▼       ▼
Report   Continue
  │
  ▼
Supervisor
  │
  ▼
Command Centre

The system must not be designed to determine how an individual voted or to record a person's secret ballot choice.

24. MODULE 19 — INCIDENT MANAGEMENT
Incident categories
Technical
Logistics
Communication
Agent issue
Polling-unit operational issue
Security-related
Other

Workflow
Agent
 ↓
Create Incident
 ↓
Classify
 ↓
Attach Evidence if Appropriate
 ↓
Submit
 ↓
Supervisor
 ↓
Escalate
 ↓
Command Centre
 ↓
Resolution

25. MODULE 20 — AUDIT & COMPLIANCE
Every important action should be traceable.

Audit events
Login
Logout
Create
Update
Deactivate
Import
Export
Permission change
User creation
User suspension
Administrative activity

Audit record
USER
 ↓
ACTION
 ↓
MODULE
 ↓
RECORD
 ↓
TIMESTAMP
 ↓
DEVICE/IP
 ↓
RESULT

26. MODULE 21 — PRIVACY & DATA GOVERNANCE
Because the system will potentially handle personal and political-support information, privacy must be considered during the design stage.

Requirements
Privacy notice
Data-source recording
Purpose limitation
Access control
Consent/lawful-basis recording where applicable
Communication opt-out
Data correction
Retention policy
Deletion/anonymization
Audit trail
Secure data storage

27. FACIAL SCANNING / BIOMETRIC REQUIREMENT
Facial recognition should not be included in the initial MVP.
If the Client later requires biometric identification, it should become a separate project module subject to:
1. Legal assessment.
2. Privacy impact assessment.
3. Defined lawful purpose.
4. Appropriate authorization.
5. Biometric-data security.
6. Restricted access.
7. Retention policy.
8. Data-subject rights.
9. Independent testing.

The VTS should not be designed to identify an unknown person from a face and then retrieve their NIN, phone number or private address from an unauthorized database.

28. DATABASE REQUIREMENTS
A relational database should be used.
Core tables
users
roles
permissions
user_roles
campaigns
aspirants
states
lgas
wards
polling_units
campaign_areas
agents
supporters
supporter_contacts
contact_history
canvassing
followups
events
event_attendance
field_activities
gps_logs
incidents
communications
notifications
imports
import_records
audit_logs
settings

Important relationships
CAMPAIGN
   │
   ├── ASPIRANT
   ├── USERS
   ├── AGENTS
   └── SUPPORTERS
          │
          ├── CONTACT HISTORY
          ├── CANVASSING
          └── FOLLOW-UPS

29. API REQUIREMENTS
The backend API should provide endpoints for:

Authentication
POST /api/auth/login
POST /api/auth/logout
POST /api/auth/refresh
POST /api/auth/forgot-password

Supporters
GET    /api/supporters
GET    /api/supporters/{id}
POST   /api/supporters
PUT    /api/supporters/{id}
DELETE /api/supporters/{id}

Agents
GET    /api/agents
POST   /api/agents
PUT    /api/agents/{id}

Canvassing
GET  /api/canvassing
POST /api/canvassing

Follow-ups
GET  /api/followups
POST /api/followups
PUT  /api/followups/{id}

Reports
GET /api/reports/dashboard
GET /api/reports/agents
GET /api/reports/geography
GET /api/reports/campaign

The exact API specification should be finalized during system architecture.

30. DEVELOPMENT REQUIREMENTS

Hardware
Development
Modern development computers
Android testing devices
iOS testing environment where required
GPS-enabled mobile devices

Production
Cloud/VPS server
Secure database server
Backup storage
SSL certificate
Domain

31. SOFTWARE REQUIREMENTS
A possible technology stack is:

Frontend
HTML5
CSS3
Bootstrap 5
JavaScript
Chart.js

Backend
PHP 8.x
REST API

Database
MySQL 8.x

Mobile
React Native

Maps
Approved mapping service/API

Infrastructure
Linux
Nginx/Apache
SSL/TLS
Firewall
Automated backups

The final stack can be adjusted during architecture based on performance, scalability and deployment requirements.

32. SECURITY REQUIREMENTS
The system must implement:
HTTPS
Secure password hashing
Role-Based Access Control
API authentication
Input validation
SQL injection protection
CSRF protection where applicable
XSS protection
Rate limiting
Secure sessions
Database access restrictions
Audit logs
Backup encryption where appropriate
Privileged-account protection

33. DEVELOPMENT PHASES

PHASE 1 — REQUIREMENT ANALYSIS
Activities
Client interview
Requirement gathering
User identification
Workflow analysis
Data requirements
Security requirements
Privacy requirements
Integration requirements

Output
Software Requirements Specification (SRS)

34. PHASE 2 — SYSTEM DESIGN
Activities
System architecture
Database architecture
API architecture
Security architecture
Mobile architecture
Offline architecture

Outputs
Architecture diagram
ERD
API specification
Security model

35. PHASE 3 — UI/UX DESIGN
Design
Login
Dashboard
Contact management
Agent management
Canvassing
Follow-up
Maps
Reports
Mobile application
Command centre

Output
Approved UI/UX prototype.
36. PHASE 4 — DATABASE DEVELOPMENT
Steps
1. Create database.
2. Create migrations.
3. Create tables.
4. Establish relationships.
5. Add indexes.
6. Add constraints.
7. Create seed data.
8. Test database.
9. Configure backup.

37. PHASE 5 — BACKEND DEVELOPMENT
Development order
Authentication
      ↓
Users/Roles
      ↓
Campaign
      ↓
Geography
      ↓
Supporters
      ↓
Agents
      ↓
Canvassing
      ↓
Follow-ups
      ↓
Events
      ↓
Communications
      ↓
Reports
      ↓
Audit

38. PHASE 6 — WEB PORTAL DEVELOPMENT
Development sequence
Login
 ↓
Dashboard
 ↓
Campaign
 ↓
Users
 ↓
Geography
 ↓
Supporters
 ↓
Agents
 ↓
Canvassing
 ↓
Follow-ups
 ↓
Events
 ↓
Communication
 ↓
Reports
 ↓
Election Operations
 ↓
Incidents
 ↓
Audit
 ↓
Settings

39. PHASE 7 — MOBILE APPLICATION DEVELOPMENT
Development sequence
Login
 ↓
Dashboard
 ↓
My Area
 ↓
Search Contact
 ↓
Register Contact
 ↓
Contact Profile
 ↓
Canvassing
 ↓
Follow-up
 ↓
GPS
 ↓
Offline Mode
 ↓
Synchronization
 ↓
Notifications

40. PHASE 8 — INTEGRATION
Possible integrations:
Mapping
SMS
WhatsApp Business
Email
Push notifications
Cloud storage

Every integration should be tested independently before being incorporated into production.

41. PHASE 9 — TESTING
Functional testing
Verify every module.
Security testing
Authentication
Authorization
API
Database
Sessions

Performance testing
Concurrent users
Large datasets
API response time

Mobile testing
Android
Different screen sizes
Offline mode
GPS
Synchronization

User Acceptance Testing
Client representatives test the completed system against the approved requirements.

42. PHASE 10 — DEPLOYMENT
Deployment workflow
SERVER
 ↓
Operating System
 ↓
Web Server
 ↓
Database
 ↓
Application
 ↓
Environment Variables
 ↓
SSL
 ↓
Firewall
 ↓
Backup
 ↓
Monitoring
 ↓
Production Testing
 ↓
GO LIVE

43. PHASE 11 — TRAINING
Training should be provided to:
Administrators
System administration.
Campaign Directors
Dashboard and campaign management.
Coordinators
Geographic and agent management.
Data Officers
Data management/import.
Field Agents
Mobile application and field operations.

44. PHASE 12 — MAINTENANCE
After deployment:
Corrective
Fix system defects.
Preventive
Security updates and backups.
Adaptive
Updates for external APIs and operating systems.
Enhancement
New modules and functionality.

45. MVP DEVELOPMENT PRIORITY
For the first operational release, the following should receive priority:
CORE
1. Authentication
2. User roles
3. Aspirant
4. Campaign
5. Geography
6. Supporter CRM
7. Agent management
8. Canvassing
9. Follow-ups
10. Dashboard
11. Reports
12. Audit

SECONDARY
13. Mobile application
14. GPS
15. Offline mode
16. Events
17. Notifications

ADVANCED
18. SMS
19. WhatsApp
20. Advanced analytics
21. Advanced command centre
22. Multi-campaign architecture

46. END-TO-END DEVELOPMENT WORKFLOW
CLIENT REQUIREMENTS
                           │
                           ▼
                  REQUIREMENT ANALYSIS
                           │
                           ▼
                     SRS APPROVAL
                           │
                           ▼
                  SYSTEM ARCHITECTURE
                           │
                           ▼
                     DATABASE DESIGN
                           │
                           ▼
                       UI / UX
                           │
                           ▼
                    BACKEND / API
                           │
             ┌─────────────┴─────────────┐
             ▼                           ▼
        WEB PORTAL                 MOBILE APP
             │                           │
             └─────────────┬─────────────┘
                           ▼
                       INTEGRATION
                           │
                           ▼
                         TESTING
                           │
                           ▼
                  USER ACCEPTANCE TEST
                           │
                           ▼
                       DEPLOYMENT
                           │
                           ▼
                         TRAINING
                           │
                           ▼
                         GO-LIVE
                           │
                           ▼
                  MAINTENANCE & SUPPORT

47. FINAL SYSTEM WORKFLOW
The completed VTS will operate according to the following cycle:
ASPIRANT
                       ↓
                  CAMPAIGN
                       ↓
                CAMPAIGN TEAM
                       ↓
                 GEOGRAPHY
                       ↓
                FIELD AGENTS
                       ↓
              CONTACT REGISTRATION
                       ↓
                 VALIDATION
                       ↓
              SUPPORTER CRM
                       ↓
                 ASSIGNMENT
                       ↓
                  CANVASSING
                       ↓
              CONTACT OUTCOME
                  ↙         ↘
              COMPLETE    FOLLOW-UP
                            ↓
                       TASK ASSIGNMENT
                            ↓
                         CONTACT
                            ↓
                         UPDATE
                            ↓
                       COMPLETION
                            ↓
                    DATA ANALYTICS
                            ↓
                        DASHBOARD
                            ↓
                         REPORTS
                            ↓
                  CAMPAIGN COMMAND
                       CENTRE

48. KEY DEVELOPMENT PRINCIPLES
The VTS development by Mirror Age Concepts should follow these principles:
1. Privacy by Design
Privacy should be considered from the architecture stage rather than added after development.
2. Security by Design
Authentication, authorization, encryption and auditability should be built into every module.
3. Mobile First for Field Operations
Field agents should be able to perform their major tasks from a mobile device.
4. Offline First
Critical field functions should continue operating when internet connectivity is unavailable.
5. Modular Architecture
Each module should be independently maintainable and expandable.
6. API First
The web and mobile applications should communicate through a secure API.
7. Scalable Database
The database should support expansion from a single campaign to larger deployments.
8. Auditability
Important data changes must be traceable.
9. Lawful Data Processing
Only authorized and appropriately sourced data should enter the platform.
10. Secret-Ballot Protection
The platform must never attempt to identify or record how an individual voted.

49. FINAL DEVELOPMENT MODEL
The VTS can therefore be structured into five major operational layers:
┌───────────────────────────────────────────┐
│       1. CAMPAIGN COMMAND CENTRE          │
│       Dashboard • Reports • Analytics      │
├───────────────────────────────────────────┤
│       2. CAMPAIGN CRM                     │
│       Contacts • Agents • Follow-ups       │
├───────────────────────────────────────────┤
│       3. FIELD OPERATIONS                  │
│       Canvassing • GPS • Tasks • Events    │
├───────────────────────────────────────────┤
│       4. DATA & INTEGRATION                │
│       API • Database • Maps • Messaging    │
├───────────────────────────────────────────┤
│       5. SECURITY & GOVERNANCE             │
│       RBAC • Audit • Privacy • Backup      │
└───────────────────────────────────────────┘
This structure gives Mirror Age Concepts a clear blueprint for moving from the approved project requirements into the SRS, database ERD, UI/UX screens, API specification and actual software development.
