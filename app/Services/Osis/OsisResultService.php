<?php

namespace App\Services\Osis;

use App\Models\Calon;
use App\Models\OsisElection;
use App\Models\Pemilih;
use App\Models\Voting;
use Illuminate\Database\Eloquent\Collection;

/**
 * Agregasi hasil pemilihan OSIS: statistik global, partisipasi, dan
 * perolehan suara per calon (election-scoped).
 *
 * Semua query dipindahkan apa adanya dari OSISController — termasuk
 * ketergantungan pada scope active/valid/ordered.
 */
class OsisResultService
{
    /**
     * Election aktif, atau election terakhir sebagai fallback.
     */
    public function currentOrLatestElection(): ?OsisElection
    {
        return OsisElection::active()->first() ?? OsisElection::query()->latest()->first();
    }

    /**
     * Statistik ringkas dashboard/analytics (dipakai juga sebagai isi cache).
     *
     * @return array{total_calon: int, total_pemilih: int, total_votes: int, voting_percentage: float}
     */
    public function dashboardStats(): array
    {
        return [
            'total_calon' => Calon::active()->count(),
            'total_pemilih' => Pemilih::active()->count(),
            'total_votes' => Voting::valid()->count(),
            'voting_percentage' => $this->globalVotingPercentage(),
        ];
    }

    /**
     * Persentase partisipasi GLOBAL (semua election).
     */
    public function globalVotingPercentage(): float
    {
        $totalPemilih = Pemilih::active()->count();
        $totalVotes = Voting::valid()->count();

        if ($totalPemilih === 0) {
            return 0;
        }

        return round(($totalVotes / $totalPemilih) * 100, 2);
    }

    /**
     * Kandidat aktif + jumlah vote (global).
     *
     * @return Collection<int, Calon>
     */
    public function candidateVoteCounts(): Collection
    {
        return Calon::active()->ordered()->withCount('votings')->get();
    }

    /**
     * Vote terbaru (global).
     *
     * @return Collection<int, Voting>
     */
    public function recentVotes(int $limit): Collection
    {
        return Voting::with(['calon', 'pemilih'])
            ->valid()
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Ringkasan partisipasi anonim (selalu aman ditampilkan).
     *
     * @return array{totalPemilih: int, sudahMemilih: int, belumMemilih: int}
     */
    public function participationSummary(): array
    {
        return [
            'totalPemilih' => Pemilih::active()->count(),
            'sudahMemilih' => Pemilih::sudahMemilih()->count(),
            'belumMemilih' => Pemilih::belumMemilih()->count(),
        ];
    }

    /**
     * Total vote valid untuk satu election.
     */
    public function countValidVotesForElection(OsisElection $election): int
    {
        return Voting::where('election_id', $election->id)->valid()->count();
    }

    /**
     * Vote terbaru untuk satu election.
     *
     * @return Collection<int, Voting>
     */
    public function recentVotesForElection(OsisElection $election, int $limit): Collection
    {
        return Voting::with(['calon', 'pemilih'])
            ->where('election_id', $election->id)
            ->valid()
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Build election-scoped voting results untuk halaman hasil & export.
     *
     * NOTE: calons & pemilihs tables have NO election_id column (calons schema is
     * global, not per-election). Votes are linked to elections via votings.election_id:
     *  - Per-candidate totals → constrain Calon's votings relation by election_id + valid
     *  - Total voters        → Pemilih::active() (consistent with results())
     *  - Total votes         → Voting for this election (valid only)
     *
     * @return array{results: Collection<int, Calon>, totalVoters: int, totalVoted: int, votePercentage: float}
     */
    public function buildResultsForElection(OsisElection $election): array
    {
        $electionId = $election->id;

        $results = Calon::active()
            ->ordered()
            ->withCount(['votings' => function ($query) use ($electionId) {
                $query->where('election_id', $electionId)->valid();
            }])
            ->orderByDesc('votings_count')
            ->get();

        $totalVoters = Pemilih::active()->count();
        $totalVoted = Voting::where('election_id', $electionId)->valid()->count();
        $votePercentage = $totalVoters > 0 ? round(($totalVoted / $totalVoters) * 100, 2) : 0;

        return [
            'results' => $results,
            'totalVoters' => $totalVoters,
            'totalVoted' => $totalVoted,
            'votePercentage' => $votePercentage,
        ];
    }
}
