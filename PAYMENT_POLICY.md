# LaraGuard — Payment, Billing, Refund & Compliance Policy

**Effective Date:** December 7, 2026  
**Primary Payment Provider:** Payoneer (USD invoicing for international clients)  
**Billing Currency:** United States Dollars (**USD**)

---

## 1. Accepted Payment Method
- LaraGuard collects international B2B payments exclusively via **Payoneer** (Payoneer Payment Requests or direct transfers to LaraGuard's approved Payoneer USD Receiving Account).
- Alternative processors (Stripe, PayPal, Polar, Paddle) are **not** offered at this stage.
- **Activation Gate:** Live payment collection is activated only after the founder completes Payoneer identity verification, bank linking, and Receiving Account / Request a Payment approval. No client payment is requested prior to written scope confirmation.

## 2. Standard Payment Schedules by Service
1. **Free Laravel Health Audit (\$0):** No payment required. Read-only lifecycle & dependency assessment delivered within 48 hours.
2. **One-Time Maintenance, Cleanup & Upgrade Projects (Fixed Scope):**
   - **50% Deposit** due before work begins on the dedicated upgrade/remediation branch.
   - **50% Final Balance** due within **5 business days** of delivering the passing Pull Request, test summary, and walkthrough—prior to post-merge handover sign-off.
3. **Monthly Laravel Care Plans (\$249/mo Essential | \$499/mo Growth | \$199/mo Agency Multi-App Wholesale):**
   - Billed **monthly in advance** via manual USD Payoneer invoice due within **5 business days** of issue date.
   - **No Automatic Recurring Billing Promise:** Unless Payoneer explicitly confirms eligibility for automated recurring billing on both accounts, Care Plan invoices are issued manually each month with 7 days' advance notice.
   - Unused monthly engineering hours do not roll over to subsequent billing periods.

## 3. Invoice Verification & Recordkeeping Integrity
- An invoice is marked **`paid`** in LaraGuard's CRM **only after** the founder independently signs into Payoneer and confirms the settled USD balance and official Payoneer **Transaction Reference ID**.
- Client payment screenshots, verbal confirmations, or pending authorizations are never recorded as confirmed payments.
- All invoices, Payoneer transaction receipts, and local Pakistani bank remittance records are retained for accurate accounting and local compliance review. *(LaraGuard does not provide tax or legal advice; local tax filings follow official guidance from FBR/SBP and qualified local advisors.)*

## 4. Refund & Cancellation Terms
- **Before Work Begins:** If a client cancels a one-time project before branch setup or remediation work starts, any deposit paid is refundable **100% minus non-refundable payment processing/transfer fees**.
- **During a One-Time Project:** If a client cancels mid-sprint, the initial 50% deposit covers engineering time and static/upgrade work already performed and is non-refundable; all completed branch commits up to cancellation are handed over.
- **14-Day Upgrade Regression Warranty:** For 14 calendar days after merging a completed upgrade Pull Request, any regression directly caused by LaraGuard's upgrade changes is remediated at no extra charge.
- **Monthly Care Plans:** Month-to-month with zero long-term lock-in. Cancel anytime with at least **7 days' written notice** prior to the next monthly invoice date. Monthly fees for an already-active billing period are non-refundable once maintenance work or weekly CI checks have commenced for that month.

## 5. Security & Credential Protection
- LaraGuard never stores Payoneer passwords, 2FA/OTP codes, security questions, API secrets, or private receiving/bank account numbers in source code, public websites, or version control.
- Client receiving payment instructions are transmitted directly on approved private invoices only.
