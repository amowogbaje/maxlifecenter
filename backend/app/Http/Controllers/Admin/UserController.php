<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;

/**
 * Contact lookup for the "individual recipients" picker (admin only, see routes/admin.php).
 */
class UserController extends Controller
{
    public function search(Request $request)
    {
        $term = trim((string) $request->get('query', ''));

        $contacts = Contact::query()
            ->where(function ($q) use ($term) {
                $q->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            })
            ->orderBy('first_name')
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'email']);

        return response()->json($contacts);
    }
}
