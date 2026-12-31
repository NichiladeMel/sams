##Some Decisions made along the way:
- We will not be using namespaces. simple "require_once" at the top of index.php.
- the parent will fill a text feild with location in their account details, but apart from this when filling applications they have to select the location on a map (similar to setting the pickup location for Uber/Pickme) and the application will save the cordinates.

- no one can be both a board member and an admin

- phone and email must be turned into mandatory fields
- updates were made to the webhook_url table (2 tables added)
- help is out of scope
- added a surrogate key for enrollment table to maintain clean rest api shape
- mis consumer related cruds complete except notifying webhook when children confirm enrollment.

- verify emails at registration
- when admin creates accounts, password should be emailed 
- more feedback from the interim to be added here.

- src/.htaccess is tracked, and it contains a JWT_SECRET. The container’s real secret is a different value, set in docker-compose.yaml, which is also committed. So there are two secrets in git, and both are in history. Anyone with repo access can forge a login cookie for any role if that value ever reaches a deployed server.

- Signoff is done one by one for now. bulk sign off will come soon

meeting notes:
git extensions
remove claude's commit message
have logs at the beginning and end of every method. - for error handling
client requested a service that runs on a docker container
is it okay to keep jwt secret as a env variable?
fontawsome library used in forgot password. - will not work offline