<?php
/**
 * Groq API Configuration
 * 
 * Set your Groq API key here or via environment variable GROQ_API_KEY
 * Get your free API key at: https://console.groq.com/
 */

return [
    // Your Groq API Key - get it from https://console.groq.com/
    // You can also set the GROQ_API_KEY environment variable instead
    'api_key' => getenv('GROQ_API_KEY') ?: '',
    
    // Default model - Production models: llama-3.1-8b-instant, llama-3.3-70b-versatile
    'model' => 'llama-3.1-8b-instant',
    
    // API endpoint
    'url' => 'https://api.groq.com/openai/v1/chat/completions',
];
?>
