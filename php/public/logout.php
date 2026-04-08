<?php

/**
 * logout.php
 *
 * Day 3: Logout script to destroy session.
 */

session_start();
session_destroy();
header('Location: login.php');
exit;
