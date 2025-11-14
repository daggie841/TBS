BEGIN
    -- Check the contribution type and update the correct column
    -- in the member_balances table.
    -- INSERT ... ON DUPLICATE KEY UPDATE is used for a single-query
    -- solution that handles both new and existing members.
    CASE p_contribution_type
        WHEN 'savings' THEN
            INSERT INTO member_balances (member_id, savings, fines, loans, others)
            VALUES (p_member_id, p_amount, 0, 0, 0)
            ON DUPLICATE KEY UPDATE
            savings = savings + p_amount;
        WHEN 'fines' THEN
            INSERT INTO member_balances (member_id, savings, fines, loans, others)
            VALUES (p_member_id, 0, p_amount, 0, 0)
            ON DUPLICATE KEY UPDATE
            fines = fines + p_amount;
        WHEN 'loans' THEN
            INSERT INTO member_balances (member_id, savings, fines, loans, others)
            VALUES (p_member_id, 0, 0, p_amount, 0)
            ON DUPLICATE KEY UPDATE
            loans = loans + p_amount;
        WHEN 'others' THEN
            INSERT INTO member_balances (member_id, savings, fines, loans, others)
            VALUES (p_member_id, 0, 0, 0, p_amount)
            ON DUPLICATE KEY UPDATE
            others = others + p_amount;
        ELSE
            -- This raises a custom error if an unrecognized
            -- contribution type is passed to the procedure.
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Unknown contribution type provided.';
    END CASE;
END