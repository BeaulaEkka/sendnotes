## 2026-05-16 - Conditional Validation for Performance
**Learning:** Laravel's `Rule::unique(...)->ignore($id)` still executes a database query even if the value hasn't changed. In forms like profile updates where the value (email) is often unchanged, this results in a redundant query.
**Action:** Apply the `unique` rule conditionally by checking if the input value differs from the model's current value (e.g., `$this->email !== $user->email ? Rule::unique(...) : null`). Use `null` as the fallback to ensure the validator ignores the entry.

## 2026-05-17 - Bail Validation Rule for Redundant Checks
**Learning:** Validation rules like `unique` or `current_password` involve database queries or expensive hashing. Without the `bail` rule, these are executed even if previous rules (like `required` or `email` format) fail.
**Action:** Always include `bail` at the start of validation rule arrays for attributes that have database-driven or computationally expensive rules to ensure early exit on failure.

## 2026-05-18 - Efficient Password Confirmation
**Learning:** Manual password validation using `Auth::validate(['email' => $user->email, 'password' => $password])` triggers a redundant database query to re-fetch the user by email.
**Action:** Use the Laravel `current_password` validation rule for authenticated users to verify their password without an extra database lookup.

## 2026-05-19 - Memoizing Rate Limiter Throttle Keys
**Learning:** The `throttleKey()` method in authentication forms is often called multiple times per request (to check, hit, and clear limits). It usually involves string operations like `Str::lower`, `Str::transliterate`, and `request()->ip()`.
**Action:** Memoize the `throttleKey()` result in a protected property within the Form object or component to avoid redundant processing.

## 2026-05-20 - Validation Rule Ordering for Efficiency
**Learning:** When using the 'bail' rule, the order of subsequent rules matters. Placing inexpensive string constraints like 'max:255' or 'confirmed' before expensive database lookups or hashing rules (like 'current_password' or 'Password::defaults()') ensures earlier exits and fewer wasted resources.
**Action:** Order validation rules from least to most expensive, starting with basic format and length checks, then local comparisons, and finally database/external checks.

## 2026-05-21 - Leveraging Idempotent Hashed Casts
**Learning:** In Laravel 10.41+, the 'hashed' model cast is idempotent; it detects if a string is already hashed via `Hash::isHashed()` and avoids double-hashing. Removing manual `Hash::make()` calls in components when the model has this cast is a performance optimization that avoids redundant logic checks and method overhead.
**Action:** Do not manually hash passwords before assigning them to model attributes that use the `hashed` cast.

## 2026-06-15 - Optimizing Validation Order for Fail-Fast
**Learning:** Even with the 'bail' rule, subsequent rules like 'lowercase' (string manipulation) and 'email' (regex matching) can be expensive when applied to large payloads. Placing inexpensive length constraints like 'max:255' before these rules ensures an earlier exit for invalid oversized inputs. Benchmarking showed an ~77% reduction in validation time for 1MB strings.
**Action:** Always place basic length and type constraints (like 'max:255', 'string') before more complex string operations ('lowercase', 'trim') or pattern matching ('email', 'regex') in validation rule arrays when using 'bail'.
