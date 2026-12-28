<?php
// Pure arithmetic/valid-input tests, no DB. Invalid input cases are covered in HTTP tests.
require_once __DIR__.'/../services/industry.php';
function industryCheck(bool $value,string $label): void {if(!$value)throw new RuntimeException($label);echo "PASS $label\n";}
industryCheck(iCapacity(0)===0,'zero pauses capacity');
industryCheck(iCapacity('100')===100,'maximum capacity');
industryCheck(iCapacity(6)===6,'normal capacity');
industryCheck(iRemaining(6,2)===4,'reserved seats counted');
industryCheck(iRemaining(2,2)===0,'fully reserved');
industryCheck(iRemaining(0,2)===0,'no negative remaining');
