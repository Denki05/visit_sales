<?php

namespace Tests;

/**
 * Pakai koneksi MySQL utama (database agenda_ao) di dalam transaksi yang
 * selalu di-rollback. phpunit.xml menetapkan default sqlite :memory: untuk
 * unit test; test fitur kunjungan/rute membutuhkan skema tabel yang sudah
 * ada di database lokal, mengikuti pola ApmLoginTest pada koneksi "apm".
 */
trait UsesAgendaDatabase
{
    protected $connectionsToTransact = ['mysql'];

    protected function setUpTraits()
    {
        config(['database.default' => 'mysql']);

        return parent::setUpTraits();
    }
}
