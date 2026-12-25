<?php

declare(strict_types=1);

namespace App\Marketing;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\RetryableException;

/**
 * `Connection::transactional()`, bei dem eine Verklemmung als solche ankommt.
 *
 * ⚠ MySQL nimmt bei einer Verklemmung die ganze Transaktion zurück, samt Savepoints. Trifft es den `flush()` darin, scheitert
 * Doctrines Rückschritt auf den Savepoint („SAVEPOINT DOCTRINE_2 does not exist"), und diese Ausnahme verdeckt die
 * Verklemmung: Statt „belegt" gab es HTTP 500. Außerdem hält Doctrine die Transaktion danach noch für offen.
 */
final class ContactTransaction
{
    /**
     * @template T
     *
     * @param \Closure(): T $vorgang
     *
     * @return T
     */
    public static function run(Connection $connection, \Closure $vorgang): mixed
    {
        try {
            return $connection->transactional($vorgang);
        } catch (DriverException $e) {
            for ($ursache = $e; null !== $ursache; $ursache = $ursache->getPrevious()) {
                if ($ursache instanceof RetryableException) {
                    if ($connection->isTransactionActive()) {
                        // Zurückzunehmen ist nichts mehr. Die nächste Abfrage verbindet neu.
                        $connection->close();
                    }

                    throw $ursache;
                }
            }

            throw $e;
        }
    }
}
