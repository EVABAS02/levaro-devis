<?php

namespace Tests\Support;

/** Signature de test : un vrai PNG minuscule, au format data URL comme celui envoyé par le navigateur. */
class SignatureFixture
{
    public static function png(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
    }
}
