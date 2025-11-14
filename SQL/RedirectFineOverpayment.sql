BEGIN
    DECLARE v_total_fine DECIMAL(12,2);
    DECLARE v_total_paid DECIMAL(12,2);
    DECLARE v_extra DECIMAL(12,2);

    -- Get fine summary for the member
    SELECT total_fine, total_paid
    INTO v_total_fine, v_total_paid
    FROM fine_summary
    WHERE member_id = p_member_id;

    -- Check if there is an overpayment
    SET v_extra = v_total_paid - v_total_fine;

    IF v_extra > 0 THEN
        -- Deduct extra from total_paid so fine is not overpaid
        UPDATE fine_summary
        SET total_paid = total_fine
        WHERE member_id = p_member_id;

        -- Add the extra amount to savings
        INSERT INTO member_balances (member_id, savings)
        VALUES (p_member_id, v_extra)
        ON DUPLICATE KEY UPDATE savings = savings + v_extra;
    END IF;
END