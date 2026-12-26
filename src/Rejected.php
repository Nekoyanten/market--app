<?php

declare(strict_types=1);

namespace Market;

/** La persona pidió algo que no se puede hacer; el mensaje se le muestra tal cual. */
final class Rejected extends \RuntimeException
{
}
