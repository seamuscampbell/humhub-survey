# Survey – HumHub Module

Create surveys inside spaces, collect one answer per member and read live results.

- Multiple question types: multiple choice, checkboxes, dropdown, short answer, long text, date, time, multiple choice grid, checkbox grid, and linear scale
- Optional "Other" fill-in-the-blank option with customizable label for multiple choice and checkboxes
- Optional anonymous answers
- Closing date, close / reopen, duplicate (`Copy`), and CSV export
- Stream integration via wall entry widget
- Own permissions: *Create surveys* and *Manage surveys*

Typical use: an organization asks its members what they think about a decision before it is made —
one survey in the space, a closing date, and the results page shows where the room stands.

## Screens

| Screen | Route |
| --- | --- |
| All surveys of the space | `/survey/survey` |
| Create a survey with its questions | `/survey/survey/create` |
| Edit a survey | `/survey/survey/edit?id=…` |
| Answer a survey | `/survey/survey/view?id=…` |
| Results with counts and percentages | `/survey/survey/results?id=…` |
| CSV export | `/survey/survey/export?id=…` |

## Requirements

- HumHub 1.15 or newer
- PHP 7.4 or newer (PHP 8.x supported)

## Installation

1. Download `humhub-survey-module.zip` and unzip it into `protected/modules/`
   of your HumHub installation, so that the folder is `protected/modules/survey`.

2. Open **Administration → Modules**, find **Survey** and click *Enable*.
   HumHub writes the registration to `protected/config/dynamic.php`; nothing has
   to be edited by hand.

3. Run the database migration. Either open **Administration → Information → Database**
   and click *Update*, or run on the console:

       php protected/yii migrate/up --migrationPath=@humhub/modules/survey/migrations

4. Open a space, go to **Space → Settings → Modules**, enable **Survey**, then set the
   permissions for *Create surveys* and *Manage surveys* in **Space → Permissions**.

5. The space menu now shows **Surveys**.

## Uninstall

Disable the module in **Administration → Modules**. The five `survey*` tables are kept so
answers are not lost. To remove everything, delete those tables and the folder
`protected/modules/survey`.

## How it works

| Piece | File |
| --- | --- |
| Module registration and events | `config.php`, `Module.php`, `Events.php` |
| Space menu entry | `Events.php` |
| Survey, question, option, response and answer records | `models/` |
| Create / edit / copy / answer / results / export actions | `controllers/SurveyController.php` |
| Stream wall entry widget | `widgets/WallEntry.php` |
| Database tables | `migrations/` |
| Screens | `views/survey/` |

Surveys are stored per space (`contentcontainer_id`), so every space has its own
surveys and its own permissions. There is no global survey area.

## Extending

- **More question types** – add a constant to `Question::getTypes()` and handle it in
  `views/survey/_answer_question.php` and in `SurveyController::actionAnswer()`.
- **Multiple answers per user** – drop the `hasAnswered()` check in `Survey::canAnswer()`.

## Acknowledgments

This module was created using **Base44** and **Gemini**.

## Disclaimer

This module is an independent implementation created entirely using clean-room methodologies. No copyright infringement against CUZY is intended, and no proprietary source code or copyrighted assets belonging to CUZY were copied or used in the development of this software.

## License

This work is licensed under the **Creative Commons Attribution-ShareAlike 4.0 International License** (`CC-BY-SA-4.0`). See [`LICENSE.md`](LICENSE.md) for details.
