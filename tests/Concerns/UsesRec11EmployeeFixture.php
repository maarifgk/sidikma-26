<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;

trait UsesRec11EmployeeFixture
{
    use RefreshDatabase {
        restoreInMemoryDatabase as protected restoreFrameworkInMemoryDatabase;
    }

    /**
     * REC-11 / RCA-003 / Defect REC11-DEF-011:
     * Keep every Employee supplementary test on the same audited,
     * non-attendance fixture. The RefreshDatabase trait otherwise takes
     * precedence over the sandbox TestCase migration hook.
     */
    protected function migrateFreshUsing()
    {
        return parent::migrateFreshUsing();
    }

    protected function migrateDatabases()
    {
        parent::migrateDatabases();
    }

    protected function restoreInMemoryDatabase()
    {
        $this->restoreFrameworkInMemoryDatabase();
        $this->rebindNamedTestPdo();
    }
}
