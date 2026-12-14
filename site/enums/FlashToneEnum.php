<?php

/*
 * How a message shown after a form is sent looks, e.g. green for something that worked.
 */

enum FlashToneEnum : string
{
    case SUCCESS = "success";
    case WARNING = "warning";
    case DANGER = "danger";
}
