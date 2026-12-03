<?php

namespace App\Enums;

enum TicketStatus: string
{
    case INTAKE = 'intake';
    case CS_TRIAGE = 'cs_triage';
    case QUEUED_DIGEST = 'queued_digest';
    case QUEUED_BREAK = 'queued_break';
    case PARKED_CIRCUIT = 'parked_circuit';
    case ESCALATED_LEAD = 'escalated_lead';
    case ASSIGNED = 'assigned';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';
    case CS_RESOLVED = 'cs_resolved';

    public function labelPelapor(): string
    {
        return match ($this) {
            self::INTAKE => 'Laporan diterima',
            self::CS_TRIAGE => 'Sedang ditinjau oleh tim CS',
            self::QUEUED_DIGEST => 'Menunggu antrean pengerjaan',
            self::QUEUED_BREAK => 'Menunggu jadwal pengerjaan',
            self::PARKED_CIRCUIT => 'Pengerjaan ditunda sementara',
            self::ESCALATED_LEAD => 'Sedang ditangani penanggung jawab',
            self::ASSIGNED => 'Sudah ditugaskan kepada tim terkait',
            self::IN_PROGRESS => 'Sedang dikerjakan',
            self::RESOLVED => 'Laporan telah diselesaikan',
            self::CS_RESOLVED => 'Laporan telah diselesaikan oleh tim CS',
        };
    }
}