<?php

namespace App\Constants;

class CostTypeConstant
{
    const int ACTIVE = 1;
    const int INACTIVE = 0;

    // Cost lines one recipe can list, and cost lines plus extra costs one production order can list
    const int MAX_RECIPE_COSTS = 20;
    const int MAX_PRODUCTION_COSTS = 30;
}
