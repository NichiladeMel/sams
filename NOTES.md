##Some Decisions made along the way:
- We will not be using namespaces. simple "require_once" at the top of index.php.
- the parent will fill a text feild with location in their account details, but apart from this when filling applications they have to select the location on a map (similar to setting the pickup location for Uber/Pickme) and the application will save the cordinates.

- Scope needs to be reduced
- fault: diagram needs to be broken down
- new diagrams need to be added to the proposal (ER, Activity diagrams etc.)
- different business processes need to be identified
- no one can be both a board member and an admin

- phone and email must be turned into mandatory fields
- updates were made to the webhook_url table (2 tables added)
- help is out of scope
- added a surrogate key for enrollment table to maintain clean rest api shape
- mis consumer related cruds complete except notifying webhook when children confirm enrollment.

- verify emails at registration
- when admin creates accounts, password should be emailed 
- more feedback from the interim to be added here.