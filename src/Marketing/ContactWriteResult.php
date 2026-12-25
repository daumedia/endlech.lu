<?php

declare(strict_types=1);

namespace App\Marketing;

/**
 * Ausgang von `FreshContactWriter::write()`. Nur bei `Written` wurde etwas geschrieben.
 */
enum ContactWriteResult
{
    case Written;

    /** Der Eintrag wurde inzwischen gelöscht — widerrufen, oder das Konto ist weg. */
    case SourceGone;

    /** Eine andere Anfrage arbeitet gerade daran. Später noch einmal. */
    case Busy;
}
