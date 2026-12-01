<?php
// init.php
// Every page file starts by including this one file.
// It loads all the function files, so pages never repeat the same require lines.

require_once __DIR__ . '/functions.php';   // helpers + sample data (backend replaces the data)
require_once __DIR__ . '/layout.php';      // header, footer, page start and end
require_once __DIR__ . '/components.php';  // small reusable pieces (cards, buttons, rows)
require_once __DIR__ . '/pages.php';       // one function per full page
