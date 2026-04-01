<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class FriendController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        // Amitiés acceptées
        $friendships = Friendship::where(function ($q) use ($userId) {
            $q->where('requester_id', $userId)->orWhere('receiver_id', $userId);
        })->where('status', 'accepted')->with(['requester', 'receiver'])->get();

        $friends = $friendships->map(fn($f) =>
            $f->requester_id === $userId ? $f->receiver : $f->requester
        );

        // Demandes reçues en attente
        $pendingRequests = Friendship::where('receiver_id', $userId)
            ->where('status', 'pending')
            ->with('requester')
            ->get()
            ->map(fn($r) => [
                'id'        => $r->id,
                'requester' => ['id' => $r->requester->id, 'name' => $r->requester->name, 'email' => $r->requester->email],
            ]);

        // Semaine précédente lun → dim
        $lastWeekStart = Carbon::now()->subWeek()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $lastWeekEnd   = Carbon::now()->subWeek()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        $friendsData = $friends->map(function ($friend) use ($lastWeekStart, $lastWeekEnd) {

            $logs = WorkoutLog::where('user_id', $friend->id)
                ->whereNotNull('finished_at')
                ->whereBetween('started_at', [$lastWeekStart, $lastWeekEnd])
                ->with(['exercises', 'session:id,name,color'])
                ->get();

            // Séances par jour (0=Lun … 6=Dim)
            $sessionsByDay = array_fill(0, 7, 0);
            foreach ($logs as $log) {
                $idx = ($log->started_at->dayOfWeek + 6) % 7;
                $sessionsByDay[$idx]++;
            }

            // PRs : nouveau record perso la semaine dernière
            $logIds          = $logs->pluck('id');
            $lastWeekExs     = WorkoutLogExercise::whereIn('workout_log_id', $logIds)->get();
            $prs             = [];

            // Max par exercice sur la semaine précédente
            $weekMaxByEx = [];
            foreach ($lastWeekExs as $ex) {
                $max = collect($ex->sets)
                    ->filter(fn($s) => ($s['done'] ?? false) && ($s['weight'] ?? '') !== '')
                    ->map(fn($s) => (float) $s['weight'])
                    ->max();
                if ($max === null) continue;
                if (!isset($weekMaxByEx[$ex->exercise_id]) || $max > $weekMaxByEx[$ex->exercise_id]['weight']) {
                    $weekMaxByEx[$ex->exercise_id] = ['weight' => $max, 'name' => $ex->exercise_name];
                }
            }

            // Comparer avec le max historique avant la semaine dernière (requête unique)
            $allExerciseIds = array_keys($weekMaxByEx);
            $previousMaxByEx = collect();

            if (!empty($allExerciseIds)) {
                $previousMaxByEx = WorkoutLogExercise::whereIn('exercise_id', $allExerciseIds)
                    ->whereHas('log', fn($q) => $q
                        ->where('user_id', $friend->id)
                        ->whereNotNull('finished_at')
                        ->where('started_at', '<', $lastWeekStart)
                    )
                    ->get()
                    ->groupBy('exercise_id')
                    ->map(fn($group) =>
                        $group->flatMap(fn($e) =>
                            collect($e->sets)
                                ->filter(fn($s) => ($s['done'] ?? false) && ($s['weight'] ?? '') !== '')
                                ->map(fn($s) => (float) $s['weight'])
                        )->max()
                    );
            }

            foreach ($weekMaxByEx as $exerciseId => $data) {
                $previousMax = $previousMaxByEx->get($exerciseId);

                if ($previousMax === null || $data['weight'] > $previousMax) {
                    $prs[] = [
                        'exercise' => $data['name'],
                        'weight'   => $data['weight'],
                        'previous' => $previousMax,
                    ];
                }
            }

            return [
                'id'              => $friend->id,
                'name'            => $friend->name,
                'sessions_count'  => $logs->count(),
                'sessions_by_day' => $sessionsByDay,
                'prs'             => $prs,
            ];
        });

        return Inertia::render('Friends', [
            'user'             => Auth::user(),
            'friends'          => $friendsData->values(),
            'pending_requests' => $pendingRequests->values(),
        ]);
    }

    // Envoyer une demande d'ami par email
    public function store(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $receiver = User::where('email', $request->email)->firstOrFail();

        if ($receiver->id === Auth::id()) {
            return back()->withErrors(['email' => 'Tu ne peux pas t\'ajouter toi-même.']);
        }

        $existing = Friendship::where(function ($q) use ($receiver) {
            $q->where('requester_id', Auth::id())->where('receiver_id', $receiver->id);
        })->orWhere(function ($q) use ($receiver) {
            $q->where('requester_id', $receiver->id)->where('receiver_id', Auth::id());
        })->first();

        if ($existing) {
            return back()->withErrors(['email' => 'Une demande ou amitié existe déjà avec cet utilisateur.']);
        }

        Friendship::create([
            'requester_id' => Auth::id(),
            'receiver_id'  => $receiver->id,
            'status'       => 'pending',
        ]);

        return back();
    }

    // Accepter une demande
    public function accept(Friendship $friendship)
    {
        abort_if($friendship->receiver_id !== Auth::id(), 403);
        $friendship->update(['status' => 'accepted']);
        return back();
    }

    // Refuser / supprimer
    public function destroy(Friendship $friendship)
    {
        abort_if(
            $friendship->requester_id !== Auth::id() && $friendship->receiver_id !== Auth::id(),
            403
        );
        $friendship->delete();
        return back();
    }
}
