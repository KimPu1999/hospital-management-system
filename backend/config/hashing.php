<?php

return ['driver' => env('HASH_DRIVER', 'argon'), 'bcrypt' => ['rounds' => (int) env('BCRYPT_ROUNDS', 12)], 'argon' => ['memory' => 65536, 'threads' => 1, 'time' => 4]];
