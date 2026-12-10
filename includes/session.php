<?php

/* =========================================================
   GLOWCARE — SESSION BOOTSTRAP
   Include this file at the top of every page.
   It ensures the session is started exactly once.
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}