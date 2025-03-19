jQuery(document).on("click", "#start_prod_translate", function(e) {
    var selected_lang = jQuery("#selected_country_lang").val();
    var update_option = jQuery("input[type='radio'][name='update_prod_url']:checked").val();
    var total_page = jQuery(".total_page").val();
    e.preventDefault();
    if (selected_lang) {
        let counter = 1; // Initialize counter
        jQuery("div.basic_form_translate").hide();
        jQuery('<div class="loader"></div>').insertAfter("div.form_translation_data");
        jQuery('<div class="progress"></div>').insertAfter("div.loader"); // Add a progress div
        jQuery('<p class="progress_text">0%</p>').insertAfter("div.progress"); // Add a progress text
        const intervalId = setInterval(function() {
            if (counter <= total_page) {
                jQuery.ajax({
                    type: 'POST',
                    dataType: "json", // add data type
                    url: "<?php echo admin_url('admin-ajax.php'); ?>",
                    data: {
                        action: 'start_translating_products',
                        selected_language: selected_lang,
                        updated_option: update_option,
                        current_page: counter,
                        total_page: total_page,
                        user_id: <?php echo $user_id; ?>
                    },
                    success: function(response) {},
                    error: function(response) { // Changed from 'data' to 'response'
                        alert("error");
                    }
                });
                // Calculate and update percentage
                let percentage = Math.round((counter / total_page) * 100);
                jQuery("p.progress_text").text(percentage + "%");
                jQuery(".progress").css("width", percentage + "%");
                counter++; // Increment the counter
            } else {
                jQuery("div.loader").remove();
                jQuery("div.progress").remove(); // Remove progress div
                jQuery("p.progress_text").remove(); // Remove progress text
                jQuery("div.basic_form_translate").show();
                jQuery(".success_message").remove();
                jQuery('<p class="success_message">URL is updated successfully.</p>').insertAfter("#start_prod_translate");
                clearInterval(intervalId); // Clear the interval when the counter exceeds total_page
            }
        }, 3000);
    } else {
        alert("please select any language");
    }
});