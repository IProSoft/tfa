# Approving AccountEvents::SET_USER subscribers operating prior to TFA

## Background
The ```TfaUserSetSubscriber``` is a 'security critical' event subscriber that provides final defense for enforcement of authorization with TFA.

More details of the subscriber operations are available in [AccountEvents::SET_USER event protection](../technical/set-user-protection.md)

## Status reports
To provide site owners feedback of the proper operations of the ```TfaUserSetSubscriber``` the priority of listeners is validated as part of Drupal Core Status Reports (```admin/reports/status```)

TFA will report listener callbacks that operate with a priority higher than ```TfaUserSetSubscriber```.

## Exempting a subscriber from error reporting
:warning: Subscribers operating prior to TFA may allow users to login without completing two-factor validation.

### Evaluations prior to approving a subscriber
Site owners should validate that an event subscriber meets the following conditions:
* Does not call ```stopPropagation()```
* Prevents the login prior to calling  ```stopPropagation()```
* Validates that an account does not require prompting for TFA prior to calling ```stopPropagation()```

### Approving event subscribers
Callbacks may be exempted by configuring the ```tfa.allowed_user_set_listeners``` container parameter with an array of callbacks (as formatted in the status report).

```yml title='local.services.yml'
tfa.allowed_user_set_listeners:
  - '\Drupal\example\EventSubscriber\subscriber->objectMethod'
  - '\Drupal\example\EventSubscriber\subscriber::staticMethod'
  - 'aGlobalFunction'
```

### Unknown callbacks
Callbacks that can not be uniquely identified (anonymous functions, closures, etc.) will be described as 'Unknown callback' on the status report.  Unknown callbacks may be exempted however a warning will remain present indicating the exclusion. 

:warning: Exempting unknown callbacks may result in callbacks that have not been reviewed being permitted to disable TFA protections without warning.
