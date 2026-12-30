<?php

namespace BirchSeek\Laravel;

/**
 * The body is signed but is not an article. The message is safe to send back.
 */
final class InvalidPayload extends \DomainException {}
