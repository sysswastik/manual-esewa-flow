<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow\Admin\Resources\EsewaProofsResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Admin\Resources\EsewaProofsResource;

class ListEsewaProofs extends ListRecords
{
    protected static string $resource = EsewaProofsResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
