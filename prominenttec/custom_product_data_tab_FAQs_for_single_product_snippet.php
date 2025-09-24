<?php


function display_faqs_shortcode($atts) {
    // Define shortcode attributes
    $atts = shortcode_atts(
        array(
            'product_id' => get_the_ID(),
        ),
        $atts,
        'faqs_shortcode'
    );
    
    $product_id = $atts['product_id'];
    
    // Get tour short info repeater field count
    $repeater_count = get_post_meta($product_id, 'frequently_asked_questions', true);
    
    // If no data found, return empty
    if(empty($repeater_count) || !is_numeric($repeater_count)) {
        return '<div>No information available</div>';
    }
    
    // Generate a unique ID for this accordion instance
    $accordion_id = 'faq-accordion-' . uniqid();
    
    // Start output buffer
    ob_start();
    
    // CSS styles for accordion
    echo '<style>
        .faq-accordion {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            font-family: inherit;
        }
        
        .faq-item {
            margin-bottom: 10px;
            border: 1px solid #e5e5e5;
            border-radius: 4px;
            overflow: hidden;
            background-color: #fff;
        }
        
        .faq-question {
            position: relative;
            padding: 20px 50px 20px 20px;
            cursor: pointer;
            font-weight: 600;
            background-color: #f9f9f9;
            transition: background-color 0.3s;
        }
        
        .faq-question h4 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        
        .faq-toggle {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .faq-toggle:before,
        .faq-toggle:after {
            content: "";
            position: absolute;
            background-color: #333;
            transition: transform 0.3s ease;
        }
        
        .faq-toggle:before {
            width: 2px;
            height: 12px;
            transform: rotate(90deg);
        }
        
        .faq-toggle:after {
            width: 12px;
            height: 2px;
        }
        
        .faq-item.active .faq-toggle:before {
            transform: rotate(0);
        }
        
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            padding: 0 20px;
            transition: max-height 0.5s ease, padding 0.5s ease;
        }
        
        .faq-item.active .faq-answer {
            max-height: 1000px; /* Arbitrary large value */
            padding: 20px;
        }
        
        .faq-answer p {
            margin: 0;
            color: #666;
            line-height: 1.6;
        }
        
        /* Hover state */
        .faq-question:hover {
            background-color: #f0f0f0;
        }
        
        /* Responsive styles */
        @media (max-width: 768px) {
            .faq-question {
                padding: 15px 40px 15px 15px;
            }
            
            .faq-toggle {
                right: 15px;
            }
            
            .faq-answer {
                padding: 0 15px;
            }
            
            .faq-item.active .faq-answer {
                padding: 15px;
            }
        }
    </style>';
    
    // HTML output
    echo '<div id="' . esc_attr($accordion_id) . '" class="faq-accordion">';
    
    // Loop through repeater items
    for($i = 0; $i < $repeater_count; $i++) {
        $question = get_post_meta($product_id, 'frequently_asked_questions_' . $i . '_question', true);
        $answer = get_post_meta($product_id, 'frequently_asked_questions_' . $i . '_answer', true);
		
        
        if(!empty($question) && !empty($answer)) {
            // First item is active by default
            $active_class = ($i === 0) ? 'active' : '';
            
            echo '<div class="faq-item ' . $active_class . '">';
            
            // Display question with toggle button
            echo '<div class="faq-question">';
            echo '<h4>' . esc_html($question) . '</h4>';
            echo '<span class="faq-toggle"></span>';
            echo '</div>';
            
            // Display answer (visible only when active)
            echo '<div class="faq-answer">';
            echo '<p>' . wp_kses_post($answer) . '</p>';
            echo '</div>';
            
            echo '</div>';
        }
    }
    
    echo '</div>';
    
    // JavaScript for accordion functionality
    echo '<script>
    document.addEventListener("DOMContentLoaded", function() {
        const accordion = document.getElementById("' . $accordion_id . '");
        const questions = accordion.querySelectorAll(".faq-question");
        
        questions.forEach(question => {
            question.addEventListener("click", function() {
                const item = this.parentNode;
                const isActive = item.classList.contains("active");
                
                // Close all items
                const allItems = accordion.querySelectorAll(".faq-item");
                allItems.forEach(faqItem => {
                    faqItem.classList.remove("active");
                });
                
                // If the clicked item wasn\'t active, open it
                if (!isActive) {
                    item.classList.add("active");
                }
            });
        });
    });
    </script>';
    
    // Return the buffered content
    return ob_get_clean();
}
add_shortcode('faqs_shortcode', 'display_faqs_shortcode');