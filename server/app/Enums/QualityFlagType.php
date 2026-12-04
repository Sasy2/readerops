<?php

namespace App\Enums;

/**
 * Why a screening or a distributor was flagged for an admin to look at (S-108 to S-116, A-38
 * to A-43). A flag never changes an outcome or blocks a sale: a person reviews it.
 */
enum QualityFlagType: string
{
    /** A-11: the screening took less than the protocol's minimum time. */
    case TooFast = 'too_fast';
    /** A-80: answers came faster than the protocol's minimum answer time. */
    case TrialTooFast = 'trial_too_fast';
    /** S-04: no calibration was sent. */
    case Uncalibrated = 'uncalibrated';
    /** A-82: pixels per mm outside the protocol's plausible range. */
    case ImplausibleCalibration = 'implausible_calibration';
    /** A-43: the calibration was older than allowed when the screening started. */
    case OldCalibration = 'old_calibration';
    /** S-15: the light sensor read outside the allowed range. */
    case LightingOutOfRange = 'lighting_out_of_range';
    /** S-28: the distance or near string was not confirmed for a check that ran. */
    case NoDistanceAid = 'no_distance_aid';
    /** A-75: symbols drawn thinner than the render floor. */
    case BelowRenderFloor = 'below_render_floor';
    /** Answers that follow a fixed cycle whatever was shown, e.g. always "up". */
    case RepeatedPattern = 'repeated_pattern';
    /** S-77: a phone power that differs from the age table or the confirmed fit. */
    case PowerMismatch = 'power_mismatch';
    /** A-39: more customers registered in an hour than allowed. */
    case TooManyRegistrations = 'too_many_registrations';
    /** A-40: the same phone screened for several distributors. */
    case SharedDevice = 'shared_device';
    /** A-42: too many of a distributor's screenings ended INCOMPLETE. */
    case HighAbandonRate = 'high_abandon_rate';
}
