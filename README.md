## Two-factor Authentication (TFA) module for Drupal

TFA is a base module for providing two-factor authentication for your Drupal
site. As a base module, TFA handles the Drupal integration work,
providing flexible and well tested interfaces to enable seamless, and
configurable, choice of various two-factor authentication solutions like
Time-based One Time Passwords, SMS-delivered codes, recovery codes, or
integrations with third-party suppliers like Authy, Duo and others.

Read more about the features and use of TFA at its Drupal.org project page at
https://drupal.org/project/tfa

### Installation and use

TFA module can be installed like other Drupal modules by placing this directory
in the Drupal file system (for example, under modules/) and enabling on
the Drupal modules page.

### Configuration

TFA can be configured on your Drupal site at Administration - Configuration -
People - Two-factor Authentication. Available plugins will be listed along with
their type and configured use, if set.

Additionally, a permission is exposed to Drupal roles allowing them to skip the
TFA process -- regardless of plugins and the "require TFA" setting.

#### Default validation plugin

The plugin that will be used by default during user authentication. The plugin
must be ready for use by the authenticating account. If "Require TFA" is marked
then an account that has not setup TFA with the validation plugin will be unable
to log in.

### Plugin development

TFA plugins provide the form and validation handling for 2nd factor
authentication of a user. The TFA module will interrupt a successful username
and password authentication and begin the TFA process (see Configuration for
exceptions to this statement), passing off the form control and validation to
the active plugin.

#### Getting started

This module requires a few dependencies to be setup before it can be configured.

##### Encryption Method - [Real AES](https://www.drupal.org/project/real_aes)

An encryption method module is required to be able to use the Key and Encrypt
modules. Real AES is not the only method available, another is [Sodium](https://www.drupal.org/project/sodium).

* Install an encryption method module according to their instructions.

##### [Key](https://www.drupal.org/project/key)

The key module provides Drupal access to an encryption key you create. Setting
up the key module:

* Install the Key module.
* Generate a new key on the command line in OSX:
    `dd if=/dev/urandom bs=32 count=1 | base64 -i - > path/to/my/encrypt.key`
* This generates a 256-bit key that is base64 encoded and saves it as the file indicated in the command. 
* Add base64 flag during key generation , as it allows user to easily copy and paste the key and also encodes the key generated.

* Visit the Keys module's configuration page and "Add Key"
    * Name your Key
    * `Key type`: "Encryption"
    * `Provider`: "File"
    * `File location`: `path/to/my/encrypt.key` as generated above.
    * Save

##### [Encrypt](https://www.drupal.org/project/encrypt)

The encrypt module allows the site owner to define encryption profiles that
can be reused throughout Drupal. The TFA module requires an encryption profile
to be defined to be configured properly.

* Install the Encrypt module
* Navigate to `Configuration > System > Keys (/admin/config/system/keys) and click “Add Key”`
    * Provide your new key with `Name` and `Description` that identifies what the key is used for. In my case, I’ve named my key `TFA Login Key` and given it the description of “Key for TFA Login”.
    * `Key Type`: choose “Encryption”. This will change the form and provide a new field named “Key Size”.
    * `Key Size`: select “256”
    * `Key Provider`: choose “File”.
    * `File Location`: provide the absolute path to the key you generated above. ie, path/to/my/encrypt.key
    * Check Base64-Encoded so the module knows this key is encoded.
    * Save your new Key.
* If the form saves without error, then you’re done setting up the Key module. If you receive an error about the key being an incorrect size, it is likely due to the method in which you generated the key. Try generating your key again using the command mentioned above.

![key module new key](https://www.drupal.org/files/issues/2023-03-01/key-module-new-key.png)

##### Encrypt: Creating a reusable Encryption profile

* Since the Real AES module only provides an encryption method to Drupal, there is no additional setup required for that module and we can move on to configuring the Encrypt module.
* Now we need to create an encryption profile that uses our new Key and the Real AES encryption method. Once we do so, that encryption profile becomes available for use by other modules, and also as a service within your code.

    * Navigate to `Configuration > System > Encryption profiles` (/admin/config/system/encryption/profiles) and click `Add Encryption Profile`
    * Create a label for your new encryption profile such as `TFA Login Encryption Profile`. Any name will do that allows you to reliably identify this profile.
    * `Encryption Method`: choose `Authenticated AES (Real AES)`, and this will reload part of the form, allowing you to select a Key.
    * `Encryption Key`: choose the Key you created in the previous section.
    * Save your new Encryption Profile.

![Encryption Profile](https://www.drupal.org/files/issues/2023-03-01/encryption-profile.png)


* Once saved you will be redirected to the list of your encryption profiles. Before we go further, let’s test this out.

* Next to your encryption profile, choose the operation “Test”.
* On the next page, provide some random text to the “Text to encrypt” field and click “Encrypt”. In the “Encrypted text” field you should see a long random string of characters. This is your text encrypted.
* Copy the encrypted text and paste it into the “Text to decrypt” field, then click “Decrypt”.
* Now you should see your original text in the “Decrypted text” field.
* If your original text is the same as your decrypted text, then both your Key and Encryption Profile are setup correctly and ready to be used.

![Encryption Profile Test](https://www.drupal.org/files/issues/2023-03-02/encryption-profile-test.png)


##### TFA Configuration

Now you should be ready to configure the TFA module.

* Install the TFA module
* (Optional) Install a module providing an extra TFA plugin
* Visit the TFA module's configuration page.
    * Enable TFA
    * Select your desired Validation Plugin(s).
    * Encryption Profile: Select the Encryption Profile you created in the
      previous step.
    * Adjust other settings as desired.
    * Save
* Grant "Set up TFA for account" to "Authenticated user"
    * Consider granting "Require TFA process" for some roles
* Visit your account's TFA tab: `user/[uid]/security/tfa`
    * Configure the selected Validation Plugins as desired for your account.

##### TFA apps
Users will need an application for their phone, tablet or computer that is
capable of generating authentication codes.  As of the date of this ReadMe,
some of the more popular options include:
  * Google Authenticator (Android, iOS)
  * Microsoft Authenticator (Android, iOS)
  * Twilio Authy (Android, iOS, Windows, macOS, Linux)
  * FreeOTP (Android, iOS)
  * WinAuth (Windows)
  * GAuth Authenticator (Chrome browser extension and Chrome OS)

##### TFA, Testing, and Development

It can be hard to test user authentication in automated tests with the TFA
module enabled. Development environments also will likely struggle to login
unless they disable TFA or reset the secrets for an account. One solution is
to disable the module in the development and testing environment. To quickly
disable the module you can run these drush commands to set some config:

* Disable TFA with `drush config-set tfa.settings enabled 0`
* Enable TFA with `drush config-set tfa.settings enabled 1`
