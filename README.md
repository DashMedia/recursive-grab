recursive-grab
============

Snippet returns the value of a TV, recursively returning values from parent resources when the TV is blank. Includes an option for fallback document/tv combination.


Usage
============

```
[[recursiveGrab? &id=`[[+id]]` &tv=`myTv` &fallbackId=`[[++site_start]]` &fallbackTv=`fallbackTv`]]
```

`id` - ID of the page to start from. The current page if left out

`tv` - Name or ID of the TV

`fallbackId` - Optional. ID of a page to use when neither the page nor any of its parents has a value

`fallbackTv` - Optional. The TV to read from that page. The same TV if left out

A value of `0` stops the search: you get the fallback, or a blank, not the parent's value. If a TV has a default value, that counts as a value.

Installation
============

Install via package manager within MODX

Needs MODX 2.8.10 or newer, or MODX 3, and PHP 7.4 or newer.

Building a package
============

GitHub Actions builds the package and tests it on MODX 2.8 and 3, on every pull request and every push to `master`. Download `package` from the run's page and unzip it to get the `.transport.zip`. To install it, upload that file in the MODX manager under Extras > Installer.

To build one by hand, with any MODX 2.8 site:

```
php _build/build.php /path/to/modx
```

The version number is in `_build/build.config.php`.

Author: Jonathan Haslett <jason@dashmedia.com.au>, Aayush Sapkota <aayush@dashmedia.com.au>, Jason Carney <jason@dashmedia.com.au>
Copyright 2019

Official Documentation: https://github.com/DashMedia/recursive-grab

Bugs and Feature Requests: https://github.com/DashMedia/recursive-grab/issues
