<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/d/d3/National_Health_Service_%28England%29_logo.svg" width="200"></a>
<br><span style="color:#fff;font-size:20px">College of Leadership and Management</span></p>

# Assessment tool

---
### v2.2.12
> Updated: 30.12.2026
1. Update Livewire to 4.4.14 to fix a critical remote code execution flaw (GHSA-cj62-77f8-5j8p)
2. Update Composer dependencies to fix other security advisories (egulias/email-validator, eloquent-power-joins, masterminds/html5, league/commonmark, Carbon, nette, OpenSpout, Laravel 13.50.0 and others)

---
### v2.2.11
> Updated: 21.12.2026
1. Fix /admin showing the Filament login page instead of redirecting to Auth0 on staging and production
2. Update Composer dependencies to fix security advisories (Laravel 13.48.0, Symfony 8.2.x, Guzzle 8.8.1 and others)

---
### v2.2.10
> Updated: 18.12.2026
1. Update chart.js to 4.6.3
2. Pin GitHub Actions to commit SHAs and use the shared build and deploy workflows
3. Rebuilt on the patched nhsl-ubuntu-phpv2 base image (PHP 8.4.29, with the fixes for CVE-2026-151113, CVE-2026-150630, CVE-2026-128988, CVE-2026-151070 and CVE-2026-150691; supercronic built with Go 1.27.5)

---
### v2.2.9
> Updated: 11.12.2026
1. Add a "Show optional reflection box" toggle to scale questions (on by default), so admins can choose which questions show the optional comment box
2. Warn admins, and ask them to confirm on save, before turning the reflection box off on a question that already has answers
3. Show all of a section's questions on one page, removing the limit of 3 questions per page
4. Show external assessors' comments on a standard under a "360 feedback on {standard}" heading in the web and PDF reports

---
### v2.2.8
> Updated: 09.12.2026
1. Run a queue worker in the worker pod, so the scheduled retention jobs (expiry warnings and deletion of expired assessments) are processed; until now they were queued but never ran
2. Rebuilt on the updated nhsl-ubuntu-phpv2 base image (Debian trixie, s6-overlay 3.2.3.2, msmtp)

---
### v2.2.7
> Updated: 02.12.2026
1. Fix self assessment scores and charts including external assessors' answers
2. Radar chart shows a line for each external assessor type (Manager, Peer, Report, Other), matching the bar charts
3. Fix 360 feedback and group breakdown not showing in the report, and self reflections appearing as 360 feedback
4. Show external assessors' comments under each competency, after the self assessor's answer
5. Add `APP_SHOW_RATER_COMMENTS` setting to show or hide external assessors' comments in the report (default: off)
6. Show external assessors' comments for competencies the self assessor did not answer
7. Exclude removed external assessors' draft answers from self scores
8. Only allow the assessment owner to download the PDF report, and only once all external assessors have submitted
9. Start each standard's chart on a new page in the PDF report and improve spacing around 360 feedback and development resources

---
### v2.2.6
> Updated: 02.12.2026
1. Fix access control so users can only delete, view, download (PDF) and edit their own assessments, raters and variant selections
2. Lock Livewire ID properties and require raters to be attached to the assessment they access; block saving responses after submission
3. Disable dompdf PHP/JavaScript execution, restrict PDF resources to local/data URIs and only accept PNG data URIs for chart images
4. Sanitise admin-authored HTML (banners, signposts, questions, node descriptions, report content) with Symfony HtmlSanitizer
5. Trust only private-range proxies by default (configurable via `TRUSTED_PROXIES`)
6. Expire new rater invitation links (`RATER_INVITATION_EXPIRY_DAYS`, default 90)
7. Restrict `unserialize()` of question defaults, remove Auth0 profile debug logging and require POST for `/admin/logout`

---
### v2.2.5
> Updated: 30.11.2026
1. Update Filament to 5.12.2 (GHSA-j9c5-cjrv-grm4: RichEditor XSS) and livewire/livewire to 4.4.10
2. Update Symfony components to 8.1.12/8.1.13 (CVE-2026-133743, CVE-2026-133746, CVE-2026-133751, CVE-2026-133754, CVE-2026-133756)
3. Update league/csv to 9.29.1 (GHSA-m9j4-54gj-jvf8)

---
### v2.2.4
> Updated: 23.11.2026
1. Remove unused `lang/en.json` translations
2. Remove unused `button-link` Blade component

---
### v2.2.3
> Updated: 11.11.2026
1. Improves PDF download reliability with proper Content-Length handling and PDF validation before save
2. Make Auth0 login/logout tests use the configured Auth0 domain instead of a hardcoded branded host
3. Update Composer minor dependencies (laravel/framework 13.42, pennant, tinker, larastan, pail, sail) and mikefarah/yq action to v4.54.3
4. Update CI Node.js to 22.23.5

---
### v2.2.2
> Updated: 11.11.2026
1. Previous release deployment fix
2. Date correction in changelog for v2.2.1

---
### v2.2.1
> Updated: 10.11.2026
1. Update documentation to reflect the College of Leadership and Management rebrand

---
### v2.2.0
> Updated: 02.11.2026
1. Add audience-specific scale option variants for self and rater assessments
2. Add conditional variant matching by framework variant selections, with fallback handling
3. Add admin support for managing variant conditions and audience-specific text
4. Show Academy ID or Profile ID based on the APP_REBRAND_PROFILE_ID env var (default: Academy ID)
5. Update symfony/mime to 8.1.10 (CVE-2026-45070)

---
### v2.1.13
> Updated: 22.10.2026
1. Replace Academy ID/Id wording with translatable Profile ID labels
2. Apply npm and Composer security dependency updates
3. Add PSR-17 request factory support for Auth0 compatibility after dependency upgrades

---
### v2.1.12
> Updated: 21.10.2026
1. Rebuild image on patched PHP base image

---
### v2.1.11
> Updated: 19.10.2026
1. Show a clearer message to invited raters when no framework questions are available for their assessment

---
### v2.1.10
> Updated: 15.10.2026
1. Fix for the previous release deployment

---
### v2.1.9
> Updated: 14.10.2026
1. Update email footer
2. Add visually hidden app version for reference in the site footer
3. Add NHS login button

---
### v2.1.8
> Updated: 23.09.2026
1. Add editable banner
2. Use environment variables to control text and links

---
### v2.1.7
> Updated: 08.09.2026
1. Web and PDF report improvements
2. Improve wording on edit rater form
3. Add home link across assessment views

---
### v2.1.6
> Updated: 04.09.2026
1. Remove "please" from rater invitation email
2. Improve admin dashboard filtering
3. Add feedback status column to assessment tables
4. Allow rater group deletion
5. Automatically invite new raters when added
6. Prevent re-inviting raters who have already completed an assessment
7. Send email to assessment subject when feedback submitted
8. Notify assessment subject when assessment completed
9. Prevent edit on raters who have completed feedback

---
### v2.1.5
> Updated: 05.08.2026
1. Makes rater groups optional for all rater types
2. Improve guidance for rater group selection
3. Route 360 flow through raters step
4. Frameworks table tweaks
5. Include rater responses in assessment report

---
### v2.1.4
> Updated: 27.07.2026
1. Fix rater submission checks in 360 assessment flow
2. Make rater group mandatory if type selected is other
3. Security update
4. Pagination button improvements
5. Control 360 functionality with permissions
6. Remove "self" as default assessment rater type
7. Fix validation messages persisting when navigating to a previous question

---
### v2.1.3
> Updated: 13.07.2026
1. Add service to back-fill rater details for existing assessments
2. Manage 360 assessment raters
3. Invite raters to complete 360 assessment
4. Prevent subjects selecting themselves as a rater
5. Improve invitation email
6. Display custom error messages
7. Fix unresponsive Livewire actions after session expiry
8. Remove textarea from responses form for privacy

---
### v2.1.2
> Updated: 3.07.2026
1. Fix login/registration link wording
2. Access control validation for assessment reports
3. Heading text changes

---
### v2.1.1
> Updated: 3.07.2026
1. Fix broken contact us link

---
### v2.1.0
> Updated: 25.06.2026
1. Add rater invitation mechanism
2. Add rater assessment
3. Add data-performance to Umami analytics
4. Encrypt rater details in database
5. Store assessment subject details

---
### v2.0.0
> Updated: 11.06.2026
1. Allow for external raters
2. Filter questions by audience
3. Stop signpost links opening in new tab

---
### v1.0.16
> Updated: 26.05.2026
1. Responsive table layout for assessment listing page
2. Filament JS updates
3. Accessibility improvement in summary page for screen readers
4. Heading improvement in assessment listing page

---
### v1.0.15
> Updated: 18.05.2026
1. Stop incorrect description inheritance from previous node

---
### v1.0.14
> Updated: 18.05.2026
1. Style competency statements as inset text
2. Add framework variant attributes to assessment listing page
3. Update ReadMe, etc.
4. Package updates

---
### v1.0.13
> Updated: 06.05.2026
1. Update PDF downloads to use asynchronous handling with user feedback, removing fixed delays.
2. Lock in-use frameworks
3. Accessibility improvements WCAG: 1.3.1 – Info and Relationships
4. Improve accessibility of charts in report
5. Accessibility improvements WCAG Level A: Update page titles dynamically
6. Package updates
7. Spelling and grammar corrections

---
### v1.0.12
> Updated: 17.04.2026
1. Code refactoring and cleanup
2. Add auto delete for data retention policy compliance
3. Add auditing for user actions in admin panel

---
### v1.0.11
> Updated: 07.04.2026
1. Gotenberg integration for pdf generation
2. Upgrade to Laravel 13
3. Add settings page to dashboard

---
### v1.0.10
> Updated: 31.03.2026
1. Code refactoring and cleanup
2. Improve rich text editor for frameworks
3. Remove optional axios package

---
### v1.0.9
> Updated: 31.03.2026
1. Add Prometheus monitoring

---
### v1.0.8
> Updated: 13.03.2026
1. Add code analysis tooling (PHPStan, Pint, Rector)
2. Fix JavaScript vulnerability in chart rendering and update packages
3. Normalize error views and handle Auth0 errors
4. Add treeview for nodes in admin panel

---
### v1.0.7
> Updated: 11.03.2026
1. Improve assessment navigation so “Save and continue” advances consistently on the first click.
2. Security and dependency updates (composer & npm)
3. Add migration for settings tables
4. Change guidance title in PDF report
5. Add header and footer to dashboard

### v1.0.6
> Updated: 17.02.2026
1. Add Laravel DebugBar
2. Composer package updates
3. Optimise report generation
4. Add favicon for admin panel
5. Fix career stage label in report
6. Improve landing page

---
### v1.0.5
> Updated: 13.02.2026
1. Adds automated tests around assessment report and questions navigation
2. Package updates
3. Signpost title changes in the report

---
### v1.0.4
> Updated: 09.02.2026
1. Add signpost seeder

---
### v1.0.3
> Updated: 06.02.2026
1. Improve radar chart scoring by using more precise average values for clearer insights
2. Fix disappearing text in textareas

---
### v1.0.2
> Updated: 05.02.2026
1. Display assessment type in frameworks list
2. Include assessment type in page headings
3. Package update
4. Make footer copyright configurable
5. Disable seeding in production environments
6. Fix payload is too deep error

---
### v1.0.1
> Updated: 02.02.2026
1. Improve error handling and update labels and links
2. Fix for php deprecated issue
3. Security and package updates

---
### v1.0.0
> Updated: 23.09.2025
1. Clean framework setup with home page

---
## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
