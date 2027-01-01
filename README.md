# Tamarack & Tread

A sample WordPress site for a made-up deck builder. Its projects, prices and towns are invented.

**[Open the working site](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/vuduchile21/tamarack-tread-wordpress/main/tamarack-tread-playground.zip)** in WordPress Playground. It runs in your own browser, and you are signed in as the owner, so you can edit pages, change prices and read quote requests. Nothing you change affects anyone else.

![Home page with the deck planner](screenshots/desk.jpg)

## What is here

- `tamarack-tread/`: custom block theme, with one header, footer and set of templates for every page
- `tread-planner/`: plugin with the deck planner, quote requests, project pages and town pages
- `sample-content.php`: fills an empty WordPress with the sample pages. It deletes existing posts and pages, so never run it on a real site.
- `tests/`: checks that the plan and price match between the server and the browser
- `tamarack-tread-playground.zip`: all of it in one file for Playground

Prices are under Quotes > Planner prices.

Code: GPL 2 or later. Font: Archivo, SIL Open Font License.
