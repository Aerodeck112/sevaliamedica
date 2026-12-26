<?php

use App\Support\Vitim;

// Rutele sunt declarate de module în app/Modules/<Modul>/routes/{public,panel}.php.

// Adresa semnată la care panoul VITIM AI trimite remedieri SEO. /llms.txt rămâne al modulului Marketing.
Vitim::routes(llms: false);
