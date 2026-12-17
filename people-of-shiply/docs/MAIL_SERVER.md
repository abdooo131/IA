# Company email on Zoho Mail

Shiply's mail (name@shiply-eg.com) is hosted by Zoho Mail in its European data center. Nothing to install or run on our own servers. People of Shiply talks to Zoho in two ways: it makes and turns off mailboxes through the Zoho Mail API (HR presses Create email on a person's file), and it sends its notices through Zoho's SMTP server as people@shiply-eg.com.

Every host name and record below was checked against Zoho's own pages on 2026-12-16. Zoho shows the exact values for your account inside the admin console too: when the two differ, use what the console shows.

## Step 1: sign up, in the EU data center

1. Open https://www.zoho.eu/mail/ and choose a business plan (not Forever Free: it has no IMAP, POP or ActiveSync, so no Outlook).
2. The data center is fixed when the account is made and cannot be moved later. After signing in, the address bar must show zoho.eu (mail.zoho.eu, mailadmin.zoho.eu). If it shows zoho.com, stop and start again from zoho.eu.
3. Plan choice, from Zoho's price page (https://www.zoho.com/mail/zohomail-pricing.html, check it again before paying):
   * Mail Lite: 5 GB or 10 GB per person, no retention.
   * Mail Premium: 50 GB per person plus 50 GB retention storage, with Email Retention and eDiscovery. This is the plan to choose if the company must keep every mail, even ones a person deletes.
   * Workplace Professional: 100 GB per person with retention and eDiscovery, plus Zoho's office apps.
4. Sign up with your own name as the super admin, using shiply-eg.com as the domain.

## Step 2: prove you own shiply-eg.com (GoDaddy)

1. In the admin console (https://mailadmin.zoho.eu) open Domains, then shiply-eg.com, then Verify Domain Ownership, and choose Add a TXT record. Copy the value. It looks like zoho-verification=zb12345678.zmverify.zoho.eu
2. In GoDaddy open My Products, then shiply-eg.com, then DNS, then Add New Record:
   * Type TXT, Name @, Value the text you copied, TTL the lowest offered.
3. Wait one to two hours, then press Verify TXT record in Zoho. After it says verified you may delete that TXT record.

## Step 3: mail delivery records at GoDaddy

Delete any old MX records on shiply-eg.com first (GoDaddy often adds its own). Then add:

1. MX, Name @, Value mx.zoho.eu, Priority 10
2. MX, Name @, Value mx2.zoho.eu, Priority 20
3. MX, Name @, Value mx3.zoho.eu, Priority 50
4. SPF: TXT, Name @, Value as shown in the admin console under Domains, shiply-eg.com, Email Configuration, SPF. For EU accounts it is `v=spf1 include:zohomail.eu ~all` on new setups; older EU setups show `v=spf1 include:zoho.eu ~all`, which also works. A domain may have only one SPF record: if GoDaddy already has a TXT starting with v=spf1, edit that one instead of adding a second.
5. DKIM: in the admin console open Domains, shiply-eg.com, Email Configuration, DKIM, press Add, selector `zoho`, key 2048 bits. Copy the TXT value it makes. In GoDaddy add TXT, Name `zoho._domainkey`, Value the copied text. After an hour or so press Verify in Zoho, then make the selector the default and turn DKIM on.
6. DMARC: TXT, Name `_dmarc`, Value `v=DMARC1; p=none; rua=mailto:postmaster@shiply-eg.com`
   After two to four weeks of reports with no surprises, change p=none to p=quarantine.

Zoho's checker at https://www.zohomail.tools shows whether MX, SPF and DKIM are right.

## Step 4: people and shared addresses

1. Admin console, Users, Add: one user per person. You do not need to do this by hand for new hires: People of Shiply does it when HR presses Create email (step 7).
2. Free shared addresses are aliases on someone's mailbox (Users, open the person, Mail Accounts, Email Alias, Add). Suggested:
   * hr@ and careers@ on the HR manager.
   * info@ on whoever answers general mail.
   * postmaster@ on the CEO (DMARC reports arrive here).
3. people@shiply-eg.com sends People of Shiply's notices. Make it a user of its own (one licence), not an alias, so the app password in step 8 never depends on a person who might leave.

## Step 5: how staff open their mail

1. In a browser: https://mail.zoho.eu
2. On the phone: the Zoho Mail app (App Store or Google Play), sign in with the work email.
3. Outlook or any other mail app, by IMAP. First turn IMAP on in Zoho Mail: Settings, Mail Accounts, the address, IMAP Access. Then:
   * Incoming IMAP: imappro.zoho.eu, port 993, SSL.
   * Outgoing SMTP: smtppro.zoho.eu, port 465 SSL (or 587 TLS), sign in required.
   * User name: the full email address.
   * If the person turned on two factor sign in, Outlook needs an application specific password (step 8 shows where).
   Zoho also lists these exact servers for each person under Settings, Mail Accounts, Server Configurations Details.

## Step 6: keeping mail (archiving and retention)

1. A leaver's mailbox is turned off by People of Shiply (Zoho's Disable user), never deleted: the mail stays, nobody can sign in, mail sent to the address still arrives, and forwarding and group memberships are removed. An admin can turn the user on again to read it or to move it to someone else.
2. Retention and eDiscovery come only with Mail Premium and Workplace Professional. Turn it on in the admin console under eDiscovery, then choose how long mail is kept (a number of days, or Retain forever), so mail stays even when a person deletes it. Holds keep a person's mail past that time, for example during a dispute. Zoho's guide: https://www.zoho.com/mail/help/adminconsole/ediscovery-setup.html
3. Do not delete a leaver's user to free a licence until the mail has been kept or moved.

## Step 7: connect People of Shiply to Zoho (Create email button)

People of Shiply uses Zoho's API as you, the super admin. It can add users, read whether an address exists, and turn users off. It never deletes.

1. Open https://api-console.zoho.eu (signed in as the super admin), press Get Started, choose Self Client, press Create, then OK. Open the Client Secret tab and keep the Client ID and Client Secret open.
2. Open the Generate Code tab:
   * Scope (one line, commas, no spaces):
     `ZohoMail.organization.accounts.READ,ZohoMail.organization.accounts.CREATE,ZohoMail.organization.accounts.UPDATE,ZohoMail.accounts.READ`
   * Time duration: 10 minutes.
   * Description: People of Shiply.
   * Press Create and copy the code.
3. On your Mac, within those 10 minutes, swap the code for a refresh token. Replace the three values in capitals and run:

```bash
curl -s -X POST https://accounts.zoho.eu/oauth/v2/token -d grant_type=authorization_code -d client_id=CLIENT_ID -d client_secret=CLIENT_SECRET -d code=CODE
```

   The answer has refresh_token (long lived, this is the one to keep) and access_token (one hour). If it says invalid_code, the code ran out: make a new one in step 2.
4. Find the organization id (zoid): in the admin console open Organization and look for the Organization ID. If you cannot find it, use the access_token from step 3 (within the hour) and look for "zoid" in the answer:

```bash
curl -s https://mail.zoho.eu/api/accounts -H "Authorization: Zoho-oauthtoken ACCESS_TOKEN"
```

5. Put the values only in config.php on the server, never in chat, email or git:

```bash
ssh -i ~/.ssh/people-of-shiply_rsa ubuntu@13.53.233.36
```

```bash
sudo nano /var/www/people/config.php
```

   Add before the last line (`];`):

```php
  'mail_provider' => ['type' => 'zoho', 'dc' => 'eu', 'client_id' => 'CLIENT_ID', 'client_secret' => 'CLIENT_SECRET', 'refresh_token' => 'REFRESH_TOKEN', 'zoid' => 'ZOID', 'domain' => 'shiply-eg.com', 'enabled' => true],
```

```bash
sudo chown root:www-data /var/www/people/config.php && sudo chmod 640 /var/www/people/config.php
```

6. Test: open a person without a work email, choose an address, press Create email. The new user appears in the admin console under Users and must change the temporary password at first sign in.

The system keeps the one hour access token in data/zoho_token.json (readable only by the web server) and gets a new one by itself. If you ever revoke the Self Client or its token, repeat steps 2, 3 and 5.

## Step 8: People of Shiply's notices through Zoho

For now (CEO's choice, 2026-12-17) the system sends from the CEO's own mailbox, a.elassal@shiply-eg.com, so no extra licence is needed for people@. Use that address wherever people@shiply-eg.com appears below (the app password is made while signed in as a.elassal). Replies to welcome emails then reach the CEO. To move to people@ later, make that user, make its app password, and change the three lines in config.php; nothing else changes.

If the account is in Zoho's US data center (the admin console is mailadmin.zoho.com), every zoho.eu host in this guide becomes zoho.com: smtppro.zoho.com, imappro.zoho.com, accounts.zoho.com, api-console.zoho.com, and 'dc' => 'com' in config.php. The MX and SPF values are read from the account's own admin console.

1. Sign in as people@shiply-eg.com at https://accounts.zoho.eu, open Security, then App Passwords, and generate one named People of Shiply. If Zoho asks, turn on two factor sign in for people@ first.
2. In config.php on the server (same way as step 7), set:

```php
  'mail_from' => 'people@shiply-eg.com',
  'smtp' => ['host' => 'smtppro.zoho.eu', 'port' => 465, 'secure' => 'ssl', 'user' => 'people@shiply-eg.com', 'pass' => 'APP_PASSWORD'],
  'mail_log' => false,
```

   mail_from must be the same address as user (or one of its aliases), otherwise Zoho refuses with "553 Relaying disallowed". Port 587 with 'secure' => 'tls' also works.
3. Test: in People of Shiply open My file, turn on email notifications for yourself, and ask a colleague to send you something that makes a notice.

## Zoho pages used

* Data centers and API hosts: https://www.zoho.com/mail/help/api/getting-started-with-api.html
* OAuth and Self Client: https://www.zoho.com/mail/help/api/using-oauth-2.html and https://www.zoho.com/accounts/protocol/oauth/self-client/authorization-code-flow.html
* Add user: https://www.zoho.com/mail/help/api/post-add-user-to-org.html
* One user's details: https://www.zoho.com/mail/help/api/get-single-user.html
* Disable user: https://www.zoho.com/mail/help/api/put-to-disable-user.html
* Domain verification: https://www.zoho.com/mail/help/adminconsole/domain-verification.html
* DKIM: https://www.zoho.com/mail/help/adminconsole/dkim-configuration.html
* SMTP and IMAP: https://www.zoho.com/mail/help/zoho-smtp.html and https://www.zoho.com/mail/help/imap-access.html
* Retention and eDiscovery: https://www.zoho.com/mail/help/adminconsole/ediscovery-setup.html
