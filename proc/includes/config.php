<?php

function hashOTP($otp) {
    $secret_key = "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa"; // store in config file
    return hash_hmac("sha256", $otp, $secret_key);
}


?>