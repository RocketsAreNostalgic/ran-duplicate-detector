# Changelog

## [0.4.0](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/compare/v0.3.0...v0.4.0) (2026-12-28)


### Features

* **admin:** use shared header 2.5.0 and drop unused code ([#105](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/105)) ([0daea25](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/0daea25ab1920db2597f2e6acf3fea15518ff690))
* **admin:** use the shared footer and RAN Apps menu ([#95](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/95)) ([b8d51d8](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/b8d51d8e3f564d237abc9164bff64d00a1e30a5b))
* **block-editor:** show the title check in the toolbar ([#71](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/71)) ([6044cc3](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/6044cc34490fb76dcce37712aa486b4b8f0a29c9))
* **classic-editor:** bring back the D button and warning ([#70](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/70)) ([8f044ff](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/8f044ff084f90a4b5b958cd398a8a8f928c81185))
* **editor:** check titles automatically ([#61](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/61)) ([193efb1](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/193efb1147188d5666cfcd29b781db91a49c6aaf))
* give the plugin its new logo and colors ([#83](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/83)) ([3f77576](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/3f77576def2783c8b73c2d95e4e6b513d4557fc9))
* **matching:** check scheduled, pending and private posts ([#65](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/65)) ([7e52184](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/7e521840fcd02a3856525cf3f206862b192ebb93))
* **matching:** compare titles word by word ([#62](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/62)) ([d62ba42](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/d62ba4244249ae9fc40cae666b609cb4bdfb5192))
* **matching:** match English words with different endings ([#66](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/66)) ([743614d](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/743614d89b37313805866f1a1d3fe812d65dee87))
* **settings:** add an overview with a video of each editor ([#87](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/87)) ([df29392](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/df2939201557d20dba7903dabbd578052598a0e7))
* **settings:** end both tabs with the RAN copyright line ([#94](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/94)) ([7bf6005](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/7bf6005e78bb2a7243dc3f1ad383bd8149c4b04b))
* **settings:** offer admin-only post types ([#74](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/74)) ([663ea09](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/663ea097682865c5e537b91e31f69172b9c2af3e))
* **settings:** tidy the settings page ([#76](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/76)) ([94aaa07](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/94aaa07e26b96578ada9779ae77d52a6d644baa3))
* **settings:** use the shared RAN page header ([#78](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/78)) ([ab096b1](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/ab096b17c21b1d9ab198b55c8b5e193376eee78c))
* support WordPress 6.7 and PHP 8.0 ([#68](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/68)) ([bcc4723](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/bcc4723b4bc78c54c0202000e2bc12811d4f5d11))


### Bug Fixes

* **classic-editor:** say when confirming submits for review ([#107](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/107)) ([c5546dd](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/c5546ddbfba3605983c58562dbd01762c9efadbd))
* **classic-editor:** work when people choose their editor ([#93](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/93)) ([8cba29e](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/8cba29ee656e833ef904b12be55a339599c3995c))
* draw the Classic Editor icons in CSS ([#110](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/110)) ([3188474](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/3188474bf99190f84f35b8dacd7a0e1358ead037))
* **editor:** apply the save safeguard to custom post types ([#48](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/48)) ([128f856](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/128f856bca7c25fda14e4d1a0034e1143918faee))
* **editor:** check stored titles when a draft is published ([#52](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/52)) ([a3199d7](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/a3199d762eb866239e97873dedebfd8f29e6d4b6))
* **editor:** save the post when a duplicate check fails ([#77](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/77)) ([81281bb](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/81281bbb45670226744e4b887535826f53701ca2))
* enlarge the title button logo and settings header ([#85](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/85)) ([2eb0528](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/2eb0528d0b5261fb96486b21da46085b03823b00))
* **i18n:** make the editor scripts' text translatable ([#67](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/67)) ([9fc86f9](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/9fc86f97e2f04a7dbb6cc2509abffa8e6dcf93c8))
* **matching:** match words with a missing space ([#73](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/73)) ([aca3598](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/aca35987b044fc496edc978ab0b90fa2fbad066a))
* **matching:** treat a decimal as one number ([#75](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/75)) ([3bca5c6](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/3bca5c6a15297c6ecbb2e4d7a32bce172b1f185b))
* **settings:** show the RAN strapline in the header ([#79](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/79)) ([08e5ae5](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/08e5ae59e6175df0ef528c1c75ed897ab284ba7d))
* tidy up before the WordPress.org submission ([#103](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/103)) ([a307c23](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/a307c231dcd5709f4d321c585ac9ef9dc99e0d58))
* **uninstall:** remove settings from every site on a network ([#43](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/43)) ([4beb746](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/4beb746727a320d91fc088abe167f4cc7d505967))
* use one plugin name and align with the RAN standards ([#54](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/54)) ([0befe60](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/0befe6016cab7cfd5a45a4603ac5d1ce242d82f4))


### Miscellaneous Chores

* **release:** prepare the WordPress.org listing ([#72](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/72)) ([d30afcf](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/d30afcf445afeaf0a7f0f6a85a3ac764bc0b60e8))
* **wordpress-org:** say "same title" on the banner ([#84](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/84)) ([b7dbc78](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/b7dbc78bb5cc5eaf288363c5a2979cccb9459ae0))

## [0.3.0](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/compare/v0.2.2...v0.3.0) (2026-09-24)


### Features

* prepare protected WordPress.org releases ([c00ca2d](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/c00ca2df3d748e80211a1640e7dce17186e1946b))


### Bug Fixes

* **ci:** restore code quality baseline ([72f7303](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/72f73035bd9b232f26321fb6ca414e898e3fbfc9))
* **ci:** restore code quality baseline ([44a0f97](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/44a0f977fd56260d170325b77384f3e2a9c1fc1e))
* **release:** migrate Duplicate Detector to shared Profile B ([#22](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/22)) ([889565f](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/889565f04626c7749f92f5b2bcb1cc6bccc456df))
* **release:** qualify publication and harden recovery ([#14](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/14)) ([8ee0a07](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/8ee0a073075a2cda02e288aca2a16a27b2946c4a))
* **release:** retire historical dispatch workflow path ([#17](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/17)) ([ec311ea](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/ec311eaa8ab18ebae364a56c23badfe218661992))
* remove generated release candidates ([656ed93](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/656ed93d68d18b016e378758c09eeb48e2a7b289))


### Miscellaneous Chores

* adopt shared RAN quality profile ([#12](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/12)) ([16c2225](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/16c222580ad46e85f65050625f07368d1db5180b))
* **deps:** update PHP_CodeSniffer to 3.13.6 ([141a824](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/141a8249cf528342fbb3bada18485eb9ab80ca4f))
* **deps:** update PHP_CodeSniffer to 3.13.6 ([216b57f](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/216b57f3618fb74791b2492965f57d3f4f67025f))
* **deps:** update PHPCS tooling dependencies ([4adb7ff](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/4adb7ff8883c8d68696c63d5ec2c86cb8de620d4))
* **deps:** update PHPCS tooling dependencies ([3e761f9](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/3e761f989da2d86945f978b22bf77afa1703c174))
* **main:** release 0.2.0 ([056d370](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/056d370d714c48e12509a237bde69ad2396515ce))
* **main:** release 0.2.0 ([f411e2a](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/f411e2abdf1a01051a4a012e902d80df950f3564))
* **main:** release 0.2.1 ([55cc5e7](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/55cc5e703f2f0512f683f5635942582488cb749f))
* **main:** release 0.2.1 ([af5e16d](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/af5e16d059ac0fe02fb27770ca679b6f31f711fb))
* **main:** release 0.2.2 ([b962586](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/b962586ccf9d051f07ff45997effc21f1119d55e))
* **main:** release 0.2.2 ([f21ec96](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/f21ec9660b6bd98997a441daf8239f76fc642129))

## [0.2.2](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/compare/v0.2.1...v0.2.2) (2026-09-17)


### Bug Fixes

* **release:** qualify publication and harden recovery ([#14](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/14)) ([8ee0a07](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/8ee0a073075a2cda02e288aca2a16a27b2946c4a))


### Miscellaneous Chores

* adopt shared RAN quality profile ([#12](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/12)) ([16c2225](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/16c222580ad46e85f65050625f07368d1db5180b))

## [0.2.1](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/compare/v0.2.0...v0.2.1) (2026-08-17)


### Bug Fixes

* **ci:** restore code quality baseline ([72f7303](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/72f73035bd9b232f26321fb6ca414e898e3fbfc9))
* **ci:** restore code quality baseline ([44a0f97](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/44a0f977fd56260d170325b77384f3e2a9c1fc1e))


### Miscellaneous Chores

* **deps:** update PHP_CodeSniffer to 3.13.6 ([141a824](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/141a8249cf528342fbb3bada18485eb9ab80ca4f))
* **deps:** update PHP_CodeSniffer to 3.13.6 ([216b57f](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/216b57f3618fb74791b2492965f57d3f4f67025f))
* **deps:** update PHPCS tooling dependencies ([4adb7ff](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/4adb7ff8883c8d68696c63d5ec2c86cb8de620d4))
* **deps:** update PHPCS tooling dependencies ([3e761f9](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/3e761f989da2d86945f978b22bf77afa1703c174))

## [0.2.0](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/compare/v0.1.0...v0.2.0) (2026-07-30)


### Features

* prepare protected WordPress.org releases ([c00ca2d](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/c00ca2df3d748e80211a1640e7dce17186e1946b))


### Bug Fixes

* remove generated release candidates ([656ed93](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/commit/656ed93d68d18b016e378758c09eeb48e2a7b289))
