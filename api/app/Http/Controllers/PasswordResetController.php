<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\StoreCustomerService;
use App\Services\TransactionalEmailService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

class PasswordResetController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Password Recovery
    |--------------------------------------------------------------------------
    |
    | Supports customers, sellers and existing platform administrators.
    |
    | Employee accounts must use the dedicated IVISION employee
    | authentication and password recovery system.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Request Password Reset
    |--------------------------------------------------------------------------
    */

    public function forgotPassword(
        Request $request,
        StoreCustomerService $customers
    ): JsonResponse {

        $data = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'store' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Normalise Email Address
        |--------------------------------------------------------------------------
        */

        $email = strtolower(
            trim($data['email'])
        );

        $store = ! empty($data['store'])
            ? $customers->resolveStore($data['store'])
            : null;

        /*
        |--------------------------------------------------------------------------
        | Employee Password Recovery Isolation
        |--------------------------------------------------------------------------
        |
        | Return the same generic response to prevent disclosure
        | of employee account existence.
        |
        */

        $employeeExists = User::query()

            ->where('email', $email)

            ->where('role', 'staff')

            ->exists();

        if ($employeeExists) {

            return response()->json([
                'message' =>
                    'If an account exists with this email address, a password reset link will be sent.',
            ]);

        }

        /*
        |--------------------------------------------------------------------------
        | Existing Password Recovery
        |--------------------------------------------------------------------------
        */

        Password::sendResetLink(

            [
                'email' => $email,
            ],

            function (
                User $user,
                string $token
            ) use ($store): void {

                /*
                 * Additional protection against employee
                 * password reset notification delivery.
                 */

                if ($user->role === 'staff') {

                    return;

                }

                $user->notify(
                    new ResetPasswordNotification(
                        $token,
                        $store?->id
                    )
                );
            }
        );

        return response()->json([
            'message' =>
                'If an account exists with this email address, a password reset link will be sent.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Reset Account Password
    |--------------------------------------------------------------------------
    */

    public function resetPassword(
        Request $request,
        TransactionalEmailService $emails,
        StoreCustomerService $customers
    ): JsonResponse {

        $data = $request->validate([
            'token' => [
                'required',
                'string',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],

            'store' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Normalise Email Address
        |--------------------------------------------------------------------------
        */

        $email = strtolower(
            trim($data['email'])
        );

        $store = ! empty($data['store'])
            ? $customers->resolveStore($data['store'])
            : null;

        /*
        |--------------------------------------------------------------------------
        | Prevent Employee Password Reset
        |--------------------------------------------------------------------------
        */

        $employeeExists = User::query()

            ->where('email', $email)

            ->where('role', 'staff')

            ->exists();

        if ($employeeExists) {

            return response()->json([
                'message' =>
                    'The password reset link is invalid or has expired.',
            ], 422);

        }

        $resetUser = null;

        $notificationId = (string) Str::uuid();

        /*
        |--------------------------------------------------------------------------
        | Existing Password Reset Process
        |--------------------------------------------------------------------------
        */

        $status = Password::reset(

            [
                'email' => $email,

                'password' =>
                    $data['password'],

                'password_confirmation' =>
                    $request->input('password_confirmation'),

                'token' =>
                    $data['token'],
            ],

            function (
                User $user,
                string $password
            ) use (&$resetUser): void {

                DB::transaction(function () use (
                    $user,
                    $password,
                    &$resetUser
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | Lock Account and Revalidate Eligibility
                    |--------------------------------------------------------------------------
                    */

                    $lockedUser = User::query()

                        ->lockForUpdate()

                        ->findOrFail($user->id);

                    abort_if(

                        $lockedUser->role === 'staff',

                        422,

                        'The password reset link is invalid or has expired.'

                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Update Password
                    |--------------------------------------------------------------------------
                    */

                    $lockedUser->forceFill([

                        'password' =>
                            Hash::make($password),

                        'remember_token' =>
                            Str::random(60),

                    ])->save();

                    /*
                    |--------------------------------------------------------------------------
                    | Revoke Existing Authentication Tokens
                    |--------------------------------------------------------------------------
                    */

                    $lockedUser->tokens()->delete();

                    $resetUser = $lockedUser;

                });

                event(new PasswordReset($resetUser));
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Invalid or Expired Password Reset Token
        |--------------------------------------------------------------------------
        */

        if ($status !== Password::PASSWORD_RESET) {

            return response()->json([
                'message' =>
                    'The password reset link is invalid or has expired.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Password Change Security Notification
        |--------------------------------------------------------------------------
        */

        if ($resetUser instanceof User) {

            try {

                $businessName =
                    $store?->name ?? 'IVISION';

                $emails->queue(

                    notificationKey:
                        "user:{$resetUser->id}:password-changed:{$notificationId}",

                    emailType:
                        'password_changed',

                    recipientEmail:
                        $resetUser->email,

                    subject:
                        "Security Alert: Your Password Has Been Changed | {$businessName}",

                    recipientName:
                        $resetUser->name,

                    userId:
                        $resetUser->id,

                    storeId:
                        $store?->id
                );

            } catch (Throwable $exception) {

                report($exception);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Successful Password Reset Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'message' =>
                'Your password has been successfully reset. Please log in with your new password.',
        ]);
    }
}