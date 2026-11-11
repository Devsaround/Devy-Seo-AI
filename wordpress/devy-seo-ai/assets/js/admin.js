jQuery(document).ready(function($) {
    // FAQ template
    var faqTemplate = $('#devy-seo-ai-faq-template').html();
    var faqIndex = $('.devy-seo-ai-faq').length;

    // Add FAQ
    $('.devy-seo-ai-add-faq').on('click', function() {
        var newFaq = faqTemplate.replace(/{{index}}/g, faqIndex++);
        $('.devy-seo-ai-faqs').append(newFaq);
    });

    // Remove FAQ
    $(document).on('click', '.devy-seo-ai-remove-faq', function() {
        $(this).closest('.devy-seo-ai-faq').remove();
    });

    // Generate SEO suggestions
    $('.devy-seo-ai-generate').on('click', function() {
        var $button = $(this);
        var $spinner = $button.next('.spinner');
        var content = $('#content').val();

        if (!content) {
            alert('Please add some content first.');
            return;
        }

        $button.addClass('loading');

        $.ajax({
            url: devySeoAi.ajaxUrl,
            type: 'POST',
            data: {
                action: 'devy_seo_ai_generate',
                nonce: devySeoAi.nonce,
                content: content
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;

                    // Update fields
                    $('input[name="_devy_seo_page_title"]').val(data.page_title);
                    $('input[name="_devy_seo_meta_title"]').val(data.meta_title);
                    $('textarea[name="_devy_seo_meta_description"]').val(data.meta_description);
                    $('select[name="_devy_seo_schema_type"]').val(data.schema_type);
                    $('textarea[name="_devy_seo_internal_links"]').val(data.internal_links.join('\n'));
                    $('textarea[name="_devy_seo_external_links"]').val(data.external_links.join('\n'));
                    $('textarea[name="_devy_seo_content_improvements"]').val(data.content_improvements.join('\n'));

                    // Update FAQs
                    $('.devy-seo-ai-faqs').empty();
                    data.faqs.forEach(function(faq, index) {
                        var newFaq = faqTemplate.replace(/{{index}}/g, index);
                        var $newFaq = $(newFaq);
                        $newFaq.find('input').val(faq.question);
                        $newFaq.find('textarea').val(faq.answer);
                        $('.devy-seo-ai-faqs').append($newFaq);
                    });
                    faqIndex = data.faqs.length;
                } else {
                    alert('Error generating SEO suggestions: ' + response.data);
                }
            },
            error: function() {
                alert('Error generating SEO suggestions. Please try again.');
            },
            complete: function() {
                $button.removeClass('loading');
            }
        });
    });
}); 