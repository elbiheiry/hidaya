@if(isset($_GET['type']) && $_GET['type'] == 'web')
    @include('emails.email_header')
@endif

<!-- Bootstrap & FontAwesome -->
<header>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('public/images/favicon.ico') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.rtl.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</header>

<style>
    body { 
        background: #f8f9fa; 
        font-family: Arial, sans-serif; 
        direction: {{ request()->lang == 'ar' ? 'rtl' : 'ltr' }};
        text-align: {{ request()->lang == 'ar' ? 'right' : 'left' }};
    }
    .container { 
        max-width: 600px; 
        margin: 50px auto; 
        background: #fff; 
        padding: 20px; 
        border-radius: 8px; 
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); 
    }
    .form-group { margin-bottom: 15px; }
    .alert { margin-top: 15px; }
    .btn { width: 100%; }
    label { font-weight: bold; }
</style>

<div class="container">
    <h2>{!! ucfirst($page->title) !!}</h2>
    <p>{!! ucfirst($page->content) !!}</p>

    <!-- Alerts -->
    <div id="alert-container"></div>

    <form id="contactForm">
        @csrf
        <input type="hidden" name="lang" value="{{ request()->lang }}">

        <div class="form-group">
            <label for="name">{{ __('admin_lang.name') }}</label>
            <input type="text" name="name" id="name" class="form-control">
            <div class="text-danger error-message" id="error-name"></div>
        </div>

        <div class="form-group">
            <label for="email">{{ __('admin_lang.email') }}</label>
            <input type="email" name="email" id="email" class="form-control">
            <div class="text-danger error-message" id="error-email"></div>
        </div>

        <div class="form-group">
            <label for="subject">{{ __('admin_lang.subject') }}</label>
            <input type="text" name="subject" id="subject" class="form-control">
            <div class="text-danger error-message" id="error-subject"></div>
        </div>

        <div class="form-group">
            <label for="message">{{ __('admin_lang.message') }}</label>
            <textarea name="message" id="message" class="form-control" rows="4"></textarea>
            <div class="text-danger error-message" id="error-message"></div>
        </div>

        <button type="submit" class="btn btn-success" id="submitBtn">{{ __('admin_lang.save') }}</button>
    </form>
</div>

@if(isset($_GET['type']) && $_GET['type'] == 'web')
    @include('emails.email_footer')
@endif

<script>
$(document).ready(function() {
    $("#contactForm").submit(function(e) {
        e.preventDefault();

        let formData = $(this).serialize();
        let submitBtn = $("#submitBtn");

        $(".error-message").html("");
        $("#alert-container").html("");

        submitBtn.prop("disabled", true).text("{{ request()->lang == 'en' ? 'Sending' : 'إرسال' }}...");

        $.ajax({
            url: "{{ route('contact-inquiry') }}",
            type: "POST",
            data: formData,
            success: function(response) {
                $("#alert-container").html(`
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ request()->lang == 'en' ? 'Thank you for contacting us. We will get back to you soon.' : 'شكرا لتواصلكم معنا وسيتم التواصل معكم قريبا' }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `);
                $('.error-message').hide();
                $("#contactForm")[0].reset();
            },
            error: function(xhr) {
                let errors = xhr.responseJSON.errors;

                if (errors) {
                    $.each(errors, function(key, value) {
                        $("#error-" + key).html(value[0]).show();
                    });
                } else {
                    $("#alert-container").html(`
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ request()->lang == 'en' ? 'Something went wrong. Please try again later.' : 'حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقًا' }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    `);
                }
            },
            complete: function() {
                submitBtn.prop("disabled", false).text("{{ __('admin_lang.save') }}");
            }
        });
    });
});
</script>
