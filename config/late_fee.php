<?php

return [
    /*
    | Late fee per installment by days late (configurable).
    | 1-5 days late   => slab_1_5
    | 6-10 days late  => slab_6_10
    | 11+ days late   => slab_11_plus
    */
    'slab_1_5'    => 100,
    'slab_6_10'   => 250,
    'slab_11_plus' => 500,
];
