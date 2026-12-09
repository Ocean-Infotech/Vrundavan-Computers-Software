@extends('software.layout.app')

@section('title', 'Privacy Policy - BCA Keshod')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">

                    <h1 class="h3 mb-2">Privacy Policy for BCA Keshod</h1>
                    <p class="mb-3">
                        <strong>App Name:</strong> BCA Keshod<br>
                        <strong>Package Name:</strong> <code>com.vrundavanproject</code><br>
                        <strong>Institute:</strong> Vrundavan Computers<br>
                        <strong>Last Updated:</strong> December 9, 2026
                    </p>

                    <p>
                        This Privacy Policy explains how <strong>Vrundavan Computers</strong> ("we", "our", or "us")
                        collects, accesses, uses, shares, secures, retains, and deletes user data when you use the
                        <strong>BCA Keshod</strong> Android application (package name: <code>com.vrundavanproject</code>)
                        and its connected student services. This page is publicly accessible without login, password,
                        or any access restriction.
                    </p>

                    <h2 class="h5 mt-4">1. About the BCA Keshod App</h2>
                    <p>
                        <strong>BCA Keshod</strong> is the official student portal mobile application for students enrolled
                        at Vrundavan Computers. Student accounts are created by the institute during admission and accessed
                        using OTP-based mobile authentication. Key app features include:
                    </p>
                    <ul>
                        <li>Student login with OTP verification and profile viewing/updating.</li>
                        <li>Viewing academic details, class timetable, holiday list, and institute contact details.</li>
                        <li>Checking daily/monthly attendance, student early going records, assignments, assessments, and achievements.</li>
                        <li>Viewing test schedules, test marks, marksheets, and downloading HSC marksheet PDFs.</li>
                        <li>Viewing fee details/payment history and downloading fee receipt PDFs (fee history viewing only; no in-app payment gateway).</li>
                        <li>Receiving announcements and push notifications, viewing faculty complaint reports, and submitting student requests.</li>
                        <li>Accessing authorized student documents linked to the student profile.</li>
                    </ul>

                    <h2 class="h5 mt-4">2. Personal Information Collected</h2>
                    <p>
                        To provide these features, the BCA Keshod app collects and accesses the following user data:
                    </p>
                    <ul>
                        <li>
                            <strong>Identity &amp; Profile Details:</strong> Student ID, Admission/GR number, full name,
                            father's and mother's name, date of birth, gender, cast/category, occupation, profile photo,
                            enrollment number, SPID, UDISE, APAAR/ABC ID, and Aadhaar number (used strictly for official
                            institute and university verification).
                        </li>
                        <li>
                            <strong>Contact Information:</strong> Student mobile number, parent/guardian mobile number,
                            alternate mobile number, WhatsApp number, email address, and temporary/permanent addresses.
                        </li>
                        <li>
                            <strong>Academic, Attendance &amp; Request Data:</strong> Course, batch, class, shift,
                            attendance logs, test marks, marksheets, assignments, assessments, early going records,
                            faculty complaint reports, and student requests submitted through the app.
                        </li>
                        <li>
                            <strong>Fee Record Data:</strong> Fee amounts, payment dates, receipt numbers, and payment
                            modes recorded by the institute (Cash, Bank/Cheque/Online reference). The app does not
                            collect or store debit/credit card numbers, UPI PINs, or net-banking credentials.
                        </li>
                        <li>
                            <strong>Device &amp; Notification Data:</strong> Firebase Cloud Messaging (FCM) device token
                            and basic device details (<code>device_token</code>, <code>device_details</code>) used to
                            deliver push notifications and authorize device access.
                        </li>
                    </ul>

                    <h2 class="h5 mt-4">3. App Permissions</h2>
                    <p>
                        The BCA Keshod Android app requests only the permissions required for its core educational features:
                    </p>
                    <ul>
                        <li>
                            <strong>Internet &amp; Network State:</strong> Required to connect securely with Vrundavan
                            Computers servers to verify OTP logins and load profiles, attendance, results, notifications,
                            and receipts.
                        </li>
                        <li>
                            <strong>Notifications (<code>POST_NOTIFICATIONS</code>):</strong> Used to show important
                            college announcements, attendance alerts, exam schedules, and academic notifications.
                        </li>
                        <li>
                            <strong>Storage / Files Access (as required by Android version):</strong> Used solely when you
                            choose to download or open PDF documents such as fee receipts, HSC marksheets, or timetables
                            on your device.
                        </li>
                    </ul>
                    <p>
                        The app does not collect background GPS location, read your personal contacts, or access your
                        camera/microphone in the background.
                    </p>

                    <h2 class="h5 mt-4">4. How We Use Information</h2>
                    <ul>
                        <li>To authenticate students via mobile number and OTP verification.</li>
                        <li>To display accurate academic records, attendance, timetables, assignments, marksheets, early going logs, and fee receipts.</li>
                        <li>To process and respond to student requests submitted inside the app.</li>
                        <li>To send academic alerts, circulars, and institute notifications via push notifications.</li>
                        <li>To maintain security and prevent unauthorized access across unrecognized devices.</li>
                    </ul>

                    <h2 class="h5 mt-4">5. Third-Party Services</h2>
                    <p>
                        The BCA Keshod app relies only on the following essential third-party services (the app does
                        <strong>not</strong> use Razorpay, third-party ad networks, or behavioral analytics/tracking SDKs):
                    </p>
                    <ul>
                        <li>
                            <strong>Google Firebase (Firebase Cloud Messaging):</strong> Used strictly to deliver push
                            notifications to your registered device token.
                        </li>
                        <li>
                            <strong>Google Drive:</strong> Used by the institute to host authorized student document
                            folders accessible from the student documents section.
                        </li>
                        <li>
                            <strong>SMS / OTP Delivery Service:</strong> Used solely to send one-time passcodes (OTP)
                            to your registered mobile number during login.
                        </li>
                    </ul>

                    <h2 class="h5 mt-4">6. Data Sharing</h2>
                    <p>
                        We do <strong>not</strong> sell, rent, or trade your personal data to advertisers or unrelated
                        third parties. User data is shared only in the following limited cases:
                    </p>
                    <ul>
                        <li>With authorized faculty and administrative staff of Vrundavan Computers strictly for academic and administrative management.</li>
                        <li>With essential infrastructure providers listed in Section 5 (Firebase Cloud Messaging, Google Drive, and SMS OTP delivery) solely to operate app features.</li>
                        <li>With affiliated universities, education boards, or government authorities when required by law or academic regulations.</li>
                    </ul>

                    <h2 class="h5 mt-4">7. Data Security</h2>
                    <p>We protect user data using industry-standard technical and organizational safeguards:</p>
                    <ul>
                        <li><strong>Encryption in Transit:</strong> Data transmitted between the app and our servers is encrypted using HTTPS (SSL/TLS).</li>
                        <li><strong>Authenticated API Access:</strong> Protected student APIs require valid OAuth 2.0 (Laravel Passport) bearer tokens issued after OTP verification.</li>
                        <li><strong>Access Controls:</strong> Administrative access to student records is restricted to authenticated, permission-verified institute staff.</li>
                    </ul>

                    <h2 class="h5 mt-4">8. Data Retention and Deletion</h2>
                    <ul>
                        <li>
                            <strong>Retention:</strong> Student profile, academic, attendance, marksheet, and fee receipt
                            records are retained during the student's enrollment and afterward as required for alumni
                            verification, certificate issuance, and university/legal compliance. OTP records expire
                            automatically after verification or expiry, and FCM device tokens are cleared or replaced
                            when updated or upon logout.
                        </li>
                        <li>
                            <strong>How to Request Deletion or Correction:</strong> Students or parents/guardians may
                            request correction of inaccurate information or deletion of their app account and
                            non-mandatory personal data at any time. To submit a request, email
                            <a href="mailto:vrundavancomputerskeshod@gmail.com">vrundavancomputerskeshod@gmail.com</a>
                            with the subject <em>"Data Deletion Request - BCA Keshod"</em> and include your Full Name,
                            GR Number / Student ID, and registered mobile number (or call <strong>+91 96874 51774</strong>).
                            Verified requests are processed within <strong>15 to 30 working days</strong>, subject to
                            academic or statutory records required to be retained by law.
                        </li>
                    </ul>

                    <h2 class="h5 mt-4">9. Children's Privacy</h2>
                    <p>
                        The BCA Keshod app is intended for students enrolled with Vrundavan Computers (college and school
                        programs) and their parents/guardians. Accounts for students under 13 (or minors) are created
                        and managed exclusively by the institute with parent/guardian consent during official admission.
                        We do not allow open public sign-up for children and do not show third-party advertisements. If
                        a parent or guardian believes a child's data has been collected inaccurately or wishes to request
                        review or deletion, please contact us using the details below.
                    </p>

                    <h2 class="h5 mt-4">10. Changes to This Privacy Policy</h2>
                    <p>
                        Vrundavan Computers may update this Privacy Policy from time to time to reflect app updates or
                        regulatory requirements. Any revised policy will be published on this page with an updated
                        "Last Updated" date.
                    </p>

                    <h2 class="h5 mt-4">11. Contact Us</h2>
                    <p>
                        If you have any questions about this Privacy Policy, app permissions, or data privacy requests,
                        please contact our privacy support team:
                    </p>
                    <p>
                        <strong>Organization:</strong> Vrundavan Computers<br>
                        <strong>App:</strong> BCA Keshod (<code>com.vrundavanproject</code>)<br>
                        <strong>Privacy Support Email:</strong> <a href="mailto:vrundavancomputerskeshod@gmail.com">vrundavancomputerskeshod@gmail.com</a><br>
                        <strong>College Email:</strong> <a href="mailto:pvmsciencecollagekeshod@gmail.com">pvmsciencecollagekeshod@gmail.com</a><br>
                        <strong>Phone:</strong> +91 96874 51774 / +91 96246 51774 / 02871-231059
                    </p>
                    <p>
                        <strong>Keshod Branch:</strong><br>
                        Amrut Nagar Road, Keshod, Gujarat
                    </p>
                    <p>
                        <strong>BCA College:</strong><br>
                        PVM Campus, Veraval Road, Keshod, Gujarat
                    </p>

                    <div class="text-end mt-4">
                        <a href="{{ route('software.login') }}" class="btn btn-secondary">
                            Back to Login
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
