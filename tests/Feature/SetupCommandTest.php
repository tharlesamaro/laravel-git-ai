<?php

describe('SetupCommand', function () {

    it('registers the setup command', function () {
        $this->artisan('list')
            ->expectsOutputToContain('git:setup');
    });

    it('registers the commit command', function () {
        $this->artisan('list')
            ->expectsOutputToContain('git:commit');
    });

    it('registers the changelog command', function () {
        $this->artisan('list')
            ->expectsOutputToContain('git:changelog');
    });

});
