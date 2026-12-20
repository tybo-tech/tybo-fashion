<?php
/**
 * Atomic per-company document numbers.
 *
 * The counter row is locked by the UPSERT for the duration of the caller's
 * transaction, so two concurrent orders can never receive the same number.
 * JOB and INV share one sequence, matching the legacy behaviour where both
 * were derived from the same count.
 */
class DocumentCounter
{
    const SCOPE_JOB = 'job';

    /** Issues the next number (must be called inside the order transaction). */
    public static function issue(PDO $db, $companyId, $scope = self::SCOPE_JOB)
    {
        $key = $scope . ':' . trim((string) $companyId);
        $stmt = $db->prepare(
            'INSERT INTO document_counter (Scope, NextValue) VALUES (?, 1)
             ON DUPLICATE KEY UPDATE NextValue = NextValue + 1'
        );
        $stmt->execute(array($key));

        $stmt = $db->prepare('SELECT NextValue FROM document_counter WHERE Scope = ?');
        $stmt->execute(array($key));
        return (int) $stmt->fetchColumn();
    }

    /** Last issued number (0 when the company has never issued one). */
    public static function lastIssued(PDO $db, $companyId, $scope = self::SCOPE_JOB)
    {
        $stmt = $db->prepare('SELECT NextValue FROM document_counter WHERE Scope = ?');
        $stmt->execute(array($scope . ':' . trim((string) $companyId)));
        $value = $stmt->fetchColumn();
        return $value === false ? 0 : (int) $value;
    }
}