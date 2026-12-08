## 2.1.3 (2026-12-08)
- updated Edusharing-plugin
- VideoconferenceController: fixed 'isModerator'-logic to not allow guests as moderators through token-links
- IndexWidget: 'hide' is now available in every filter
- SubscribeCourseModal: fixed wrong parameter-name
- SubscribeModal: moved datetime-picker above Select2
- SubscribeModal: changed 'due_date'-type to datetime
- serialization of dates in axios

## 2.1.2 (2026-12-01)
- replaced dropdown-menus in IndexWidget with its own component
- Home: removed grade-title from groups
- KanbanModal: flipped logic and translation of 'only_edit_owned_items'
- KanbanStatus: fixed error when status gets updated too many times
- KanbanStatusModal: fixed movable/locked setting not working
- VideoconferenceModal: fixed 'askModerator'-switch
- SubscribeModal: fixed problems with creating group-subscriptions for certain models
- fixed UI-bug of favourite-filter if no favourite-tag exists for the user
- fixed initial active TabList-entry if no favoured items exist
- fixed setting group-subscriptions in group-view
- EnablingObjectiveModal: disabled save-button if title is empty
- TerminalObjectiveModal: disabled save-button if objective_type_id is empty
- Telescope: added conditions to remove noise

## 2.1.1 (2026-11-23)
- changed 'lockSettingsLockOnJoin' in bbb-config to true
- Modal: fixed multiple-media not working
- KanbanItem: fixed item not appearing on create
- HtmlRenderer: rebuild logic to fix content being cut off after first link
- Videoconferences: removed 'by_organization'-filter
- Videoconferences: hid TabList in Group-view
- LmsModal: changed logic to only allow storing one valid token
- MediaRenderer: added mime-type information to img-tag
- Navigationbar: fixed admins not being able to set current_org
- Telescope: stopped logging requests that failed fetching build-assets

## 2.1.0 (2026-11-16)
- upgraded to bootstrap 5
- removed/replaced most occurences of jQuery (only Select2 left)
- replaced input-labels with floating-labels
- added blacklist for organization-subscriptions
- added expiry-date to user-/group-/organization-subscriptions
- created and scheduled command for deletion of stale subscriptions
- replaced old MediumForm-component with reworked version
- added achievement-colors to global css-variables
- Migration: added 'evaluator'-column to group_user table
- added NavList-component as alternative to TabList
- TabList: changed logic to allow dynamic tab-values
- Videoconferences: added favourite/hide functionality
- MediaRenderer: changed fallback from iframe to RenderUsage
- LmsModal: full rework (better error-handling | not dependant on current_organization)
- User: changed set_current_organization logic to allow admins to change other peoples current_organization
- Organizations: only list organizations where user has schooladmin-role (does not apply for admin)
- Groups: hid old groups from being listed by default
- Groups: added setting to quickly filter by organization (badge/TabList)
- CurriculaAPI: added blacklist to index-endpoint
- CurriculaAPI: changed index-endpoint response to streamed-response
- MoodleAPI: added 'trainers'-parameter to /enrolUsers endpoint

### Fixes:
- MediaCarousel: fixed delete-icon not showing
- SubscribeModal: fixed 'firstname lastname' search
- Kanban: fixed edge-case where medium_id is set, but medium doesn't exist anymore
- Map: fixed styles messing with SubscribeModal
- CSelect: fixed 'no option found' text

## 2.0.2 (2026-10-01)
- Home: fixed Curriculum-Modal being visible for students
- fixed deletion of Exams
- deleted curriculum_group table
- changed two foreign-keys to onDelete('cascade')

## 2.0.1 (2026-09-17)
- Home: set Curricula-InfoBox to always be visible
- Home: added Curriculum-Modal
- Home: fixed hidden kanbans being listed
- Home: removed filtering courses by the users current_period_id
- Helper: fixed grouping of where-clause, fixing non-functional search

## 2.0.0 (2026-09-15)
- new dashboard
- removed sidebar (still accessible for admin-role)
- generalized structure of site-layout
- generalized calls for listing ressources to a Helper-function
- removed filtering for current_organization_id when listing ressources
- removed adminLTE-package and corresponding files
- created AchievementHistory model
- cached translations and permissions
- MapMarker: fixed delete-condition
- AuthGates: changed logic to check for current_org before getting role
- Telescope: fixed URI-tag containing query-parameters
- changed structure of BRAND_MENU (.env)
- CurriculaAPI: removed tags from 'index'-endpoint
- MoodleAPI: added getKanbanLink-endpoint

## 1.4.3 (2026-09-01)
- Authenticate: fixed objectives of global curricula not being accessible to guests
- fixed listing users in /groups/{id} for teacher-role
- replaced favicon
- set site-title to start with an uppercase letter

## 1.4.2 (2026-08-13)
- SharingModal: user-tab has a new dropdown-menu
- KanbanModal: allowed teacher-role and above to change owner
- KanbanModal: new MediumForm-component, to allow media on create
- Curriculum: hid references-field for non-global curricula
- updated edusharing-plugin to newest version
- deleted sharing_token column of users-table
- KanbanApi: changes to delete-endpoint to only allow certain Clients
- changes to MoodleApi for new Moodle-Plugin

## 1.4.1 (2026-06-03)
- User: cache role() for current request to prevent redundant DB-calls
- Kanban: added embed-view by checking if inside an iframe
- Kanban: fixed 'create PDF' throwing 500
- Videoconference: fixed endCallback if vc couldn't be found
- added 503-response if OIDC-service isn't available
- imported Curricula are now stored with type_id = 4 (user-type)
- fixed error if current_organization_id isn't set

## 1.4.0 (2026-05-21)
- replaced SAML with OIDC
- Kanban: fixed edge-case where deletion doesn't work with invalid medium-subscription
- Kanban: copying Kanbans now also copies mediumSubscription of Kanban itself
- KanbanModal: added processing-indicator when clicking 'save'-button
- Curriculum: fixed print-button calling non-existing function
- HtmlRenderer: fixed QR-Code URL when using multiple URL-parameters
- ObjectiveMedia: fixed positioning/scaling of image
- ObjectiveMedia: increased border-bottom-width from 5px to 10px
- PlanEntry: fixed MathJax not being rendered after updating description
- Title: added functionality for a 'back'-button
- fixed students having access to user-data of all other users in same organization
- LogController: only log browser-name (without version-number)
- AdminView: improved tablet-view and mobile-view
- Telescope: changed logic of which response-status to show
- Telescope: added URI-tag to requests
- Telescope: stopped saving media-entries, if their request-duration was too long
- AuthGates: fixed flawed logic when user has no current_organization_id
- replaced env()-calls with config()
- added unique-index to Users common_name column
- cached role_permissions and translations-object for slight performance increase

## 1.3.1 (2025-02-18)
- Kanbans/Curricula can now be hidden (user-specific)
- created TabList-component to generalize nav-tabs and improve mobile-view
- replaced nav-tabs in Kanbans/Curricula/SubscribeModal with TabList
- KanbanItemModal: fixed medium-button visible for guest-role
- Objective: in 'Media'-tab, fixed clicking medium not opening in Safari
- fixed listing of Kanbans/Curricula not showing subscribed through groups/organizations
- ObjectiveBox: fixed scrolling behaviour
- added migration to standardize the type of every 'color'-column to CHAR(7)
- Curriculum: fixed bug when changing objective-type of last terminal-objective
- added hover-effect and box-shadow to color-picker
- AdminPanel: added favorite/hide logs
- CurriculumModal: fixed non-admins being able to set type to global

## 1.3.0 (2025-01-29)
- added Tags-system for Kanbans and Curricula
- Kanbans/Curricula can now be favorited
- replaced static Edusharing-code with plugin
- added logic to load edusharing-media in different resolutions
- fixed mime_type not being saved on external-media
- clicking on external-media now opens them in new tab
- removed using MediumPreviewModal in kanbans
- Media: open locally uploaded PDFs in a new tab
- Media: allow deleting subscriptions by admins
- changed all v-swatches to 5x5 color-grid
- Kanbans: improved UI of ConfirmModal and error-handling
- Kanbans: added copy-note
- Kanban: added 'undo'-button after deleting KanbanStatus/KanbanItem
- Kanban: added searchbar to filter for status/items
- Kanban: always allow copy for owner/admin
- KanbanItem: scroll comments into view on opening them in last item
- updated copy-functionality for Kanban-models regarding copying Media
- allow handling of medium-subscription-delete if multiple subscriptions to the same medium exist
- removed by_organization filter in kanbans
- VideoconferenceModal: fixed selecting non-default server causing 422
- Map: now checks for edit-rights | structural changes and styling
- MapModal: hid multiple fields for non-admins
- Map: fixed initial latitude/longitude usage and changed default values
- Map: restructured initial marker-cluster and added popup on cluster-hover
- Map: show marker-popup when hovering entry in sidebar
- MarkerModal: added option to get coordinates by clicking on the map
- Objective: list enabling-objectives on 'objectives'-tab
- ObjectiveMedia: added medium-edit to change title, description and color
- added RLP-Logo to local storage
- added schulcampusRLP icons to project

## 1.2.2 (2025-10-17)
- KanbanItem: allow Comments by guests
- ObjectiveMedia: added ConfirmModal for deletion
- TerminalObjectives: fixed 'delete-objective' not sending delete-request
- Videoconference: fixed issue where users accessing through token-links didn't have access
- MediumPreviewModal: highlighted close-button to make it more visible
- MapMarker: fixed MediumSubscriptions not updating when viewing another Marker
- AchievementsApiController: created 'get'-endpoint, overhauled 'store'-endpoint and added documentation

## 1.2.1 (2025-10-06)
- Videoconference: fixed abort-condition and messages
- MapMarker: allow delete by admins
- MapMarker: fixed logic for showing edit/delete icon
- MediumPreviewModal: further improvements/overhaul and style changes
- MediaCarousel: now opens MediumPreviewModal when clicking on image
- MediaCarousel: moved 'create-links' overlay to MediumPreviewModal
- added option to load Edusharing-media in lower/higher quality
- Kanban: now loads background image in highest resolution

## 1.2.0 (2025-09-25)
- preparations for WebSockets
- updated axios to fix vulnerability
- changed translation from KanbanStatus to "Spalte"
- KanbanItem: added functionality to add (multiple) media on create
- Kanban: added missing attributes on copyKanban/copyStatus/copyItem
- Kanban: hide buttons from MediaCarousel and Comments on print
- Kanban: Comments can now be deleted by Kanban-owner
- Comments: always show delete-icon on smaller devices
- tinyMCE: fixed media-button problems
- Map: fixed created Marker not having the same type/category (thus not appearing after reload)
- LogbookEntryModal: removed media-plugin from tinyMCE and added lists
- rework of MediumPreviewModal
- MediumPreviewModal: show media in original quality instead of preview
- EdusharingMedia: added Kanban/KanbanStatus as always visible
- Authenticate: implemented logic to force SSO on token-links
- KanbanAPI: fixed delete-endpoint, validation/responses and documentation
- MediaCarousel: added loading-overlay on delete

## 1.1.1 (2025-08-27)
- LinkItem: fixed QR-Codes not rendering sometimes
- Group: fixed adding a course not refering to the correct course-ID
- RenderUsage: fixed positioning of image in Carousel
- fixed Media not opening on-clik in Safari (event not trusted)
- CertificateModal: added code-plugin
- GenerateCertificateModal: fixed listing unavailable certificates

## 1.1.0 (2025-08-21)
- KanbanItemModal/KanbanStatusModal: fixed permissions not showing on create for non-kanban-owners
- fixed authenticated users not being able to create/update/delete KanbanItem/-Status when accessing through token-link
- Kanban: most icons are now hidden on print-view
- Logbook/Map: removed import of unused 'MediumPreviewModal'
- Objective: fixed content-tab ID not being unique
- removed unused component 'KanbanTask'
- updated vite to latest (requiring: node >=22.12.0)
- updated tinyMCE to v8 (latest)
- removed 'curriculummedia' as a plugin from tinyMCE
- removed unused packages:
  - `@activix/bootstrap-datetimepicker` and `vue3-datepicker`
  - `@vue/cli-service` and `@vue/compat`
  - `cypress-vite`
  - `dompurify` and `vue-dompurify-html`
  - `laravel-mix`

## 1.0.4 (2025-08-15)
- IndexWidget: added accessibility logic
- Groups: added scope for groups with default period_id
- changed modal-header structure
- changed dropdown-toggle animation
- deleted unused/deprecated ColorPicker-component
- fixed header and sidebar overlay problems
- fixed AchievementIndicators being visible in occasions where they shouldn't
- fixed badge-counter styling
- fixed objectives-styling for tablet/mobile view
- ObjectiveBox-Header: fixed arrow positioning and accessibility
- Objectives: wip on changing layout for mobile-view
- Plan/PlanAchievements: fixed buttons styling/structure and accessibility
- AchievementIndicator: show last-updated date in local date format
- LinkItem: fixed links overflowing and special-chars being parsed to HTML

## 1.0.3 (2025-08-08)
- Kanban: fixed 'collapse-all'-toggle not working
- KanbanItem: removed isAccessible-check on /editors-request (which was causing a 403 for guests)
- fixed media not always being accessible on KanbanItems
- EdusharingMediaAdapter: fixed redirect paramter
- RenderUsage: now sends /content-request for Edusharing-media on click
- RenderUsage: fixed overlay position
- fixed topnav dropdown-menu positioning

## 1.0.2 (2025-08-06)
- Home: admins now only get their subscribed logbooks instead of all
- added 'skip navigation'-button in Header for accessibility
- restructured scss-files
- Kanban: fixed accessibility for title-component
- Kanban: fixed not being able to remove description
- KanbanItem: fixed comments/reactions structure and added accessibility
- KanbanItem: fixed sending /editors-request if user is not given
- Map: fixed problem when no marker exists
- MapModal: fixed problem with type_id/category_id fields and added toast-notification
- MarkerModal: fixed some logic and form-field-types in controller
- added seeder for MapMarkerCategory/-Type

## 1.0.1 (2025-07-23)
- Kanban: fixed bug where authenticated users didn't have access through a token-link
- KanbanItem: fixed visible-from/-to logic
- Exams: fixed exams not loading
- Users: now ordering by lastname, then firstname
- TerminalObjective: fixed error on changing type order
- Token: reset title-field on create
- Curriculum: fixed reset_order_ids function

## 1.0.0 (2025-07-16)
- fixed tinyMCE-problems when setting up project
- CertificateController: copied missing function from old version
- KanbanModal: added toast-notifications