BEGIN
    -- declarations
    DECLARE v_remaining DECIMAL(10,2) DEFAULT 0;
    DECLARE done INT DEFAULT 0;

    DECLARE v_loan_id INT;
    DECLARE v_total DECIMAL(10,2);
    DECLARE v_paid DECIMAL(10,2);

    DECLARE v_fine_id INT;
    DECLARE v_fine_total DECIMAL(10,2);
    DECLARE v_fine_paid DECIMAL(10,2);

    -- loan cursor
    DECLARE cur_loans CURSOR FOR
        SELECT id, total_amount, payment
        FROM loans
        WHERE member_id = p_member_id AND status IN ('active','defaulted')
        ORDER BY issue_date ASC;

    -- fine cursor
    DECLARE cur_fines CURSOR FOR
        SELECT id, fine_amount, paid_amount
        FROM fines
        WHERE member_id = p_member_id AND status IN ('unpaid','partial')
        ORDER BY fine_date ASC;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    -- ensure required rows exist
    INSERT INTO member_balances (member_id, savings, fines, loans, others)
    VALUES (p_member_id, 0, 0, 0, 0)
    ON DUPLICATE KEY UPDATE member_id = member_id;

    INSERT INTO fine_summary (member_id, total_fine, total_paid)
    VALUES (p_member_id, 0, 0)
    ON DUPLICATE KEY UPDATE member_id = member_id;

    INSERT INTO loan_summary (member_id, total_paid, remaining_loan)
    VALUES (p_member_id, 0, 0)
    ON DUPLICATE KEY UPDATE member_id = member_id;

    -- handle types
    IF p_type = 'fines' THEN
        SET done = 0;
        SET v_remaining = p_amount;

        OPEN cur_fines;
        fine_loop: LOOP
            FETCH cur_fines INTO v_fine_id, v_fine_total, v_fine_paid;
            IF done = 1 OR v_remaining <= 0 THEN
                LEAVE fine_loop;
            END IF;

            IF (v_fine_total - v_fine_paid) <= v_remaining THEN
                -- full fine paid
                UPDATE fines
                SET paid_amount = v_fine_total,
                    balance = 0,
                    status = 'cleared'
                WHERE id = v_fine_id;

                UPDATE fine_summary
                SET total_paid = total_paid + (v_fine_total - v_fine_paid)
                WHERE member_id = p_member_id;

                SET v_remaining = v_remaining - (v_fine_total - v_fine_paid);
            ELSE
                -- partial fine paid
                UPDATE fines
                SET paid_amount = paid_amount + v_remaining,
                    balance = fine_amount - (paid_amount + v_remaining),
                    status = 'partial'
                WHERE id = v_fine_id;

                UPDATE fine_summary
                SET total_paid = total_paid + v_remaining
                WHERE member_id = p_member_id;

                SET v_remaining = 0;
            END IF;
        END LOOP;
        CLOSE cur_fines;

        UPDATE member_balances
        SET fines = fines + (p_amount - v_remaining)
        WHERE member_id = p_member_id;

        IF v_remaining > 0 THEN
            UPDATE member_balances
            SET savings = savings + v_remaining
            WHERE member_id = p_member_id;
        END IF;

        UPDATE fine_summary fs
        JOIN (
            SELECT member_id, COALESCE(SUM(fine_amount),0) AS total_due
            FROM fines
            WHERE member_id = p_member_id
        ) x ON fs.member_id = x.member_id
        SET fs.total_fine = x.total_due;

    ELSEIF p_type = 'loans' THEN
        SET done = 0;
        SET v_remaining = p_amount;

        OPEN cur_loans;
        loan_loop: LOOP
            FETCH cur_loans INTO v_loan_id, v_total, v_paid;
            IF done = 1 OR v_remaining <= 0 THEN
                LEAVE loan_loop;
            END IF;

            IF (v_total - v_paid) <= v_remaining THEN
                UPDATE loans
                SET payment = v_total, status = 'cleared'
                WHERE id = v_loan_id;

                UPDATE loan_summary
                SET total_paid = total_paid + (v_total - v_paid),
                    remaining_loan = remaining_loan - (v_total - v_paid)
                WHERE member_id = p_member_id;

                SET v_remaining = v_remaining - (v_total - v_paid);
            ELSE
                UPDATE loans
                SET payment = payment + v_remaining
                WHERE id = v_loan_id;

                UPDATE loan_summary
                SET total_paid = total_paid + v_remaining,
                    remaining_loan = remaining_loan - v_remaining
                WHERE member_id = p_member_id;

                SET v_remaining = 0;
            END IF;
        END LOOP;
        CLOSE cur_loans;

        UPDATE member_balances
        SET loans = loans + p_amount
        WHERE member_id = p_member_id;

    ELSEIF p_type = 'savings' THEN
        UPDATE member_balances
        SET savings = savings + p_amount
        WHERE member_id = p_member_id;

    ELSE
        UPDATE member_balances
        SET others = others + p_amount
        WHERE member_id = p_member_id;
    END IF;
END


















BEGIN
    DECLARE v_remaining DECIMAL(12,2) DEFAULT 0;
    DECLARE v_total_due DECIMAL(12,2) DEFAULT 0;

    -- Ensure summary rows exist
    INSERT INTO member_balances (member_id, savings, fines, loans, others)
        VALUES (p_member_id,0,0,0,0)
    ON DUPLICATE KEY UPDATE member_id=member_id;

    INSERT INTO fine_summary (member_id, total_fine, total_paid)
        VALUES (p_member_id,0,0)
    ON DUPLICATE KEY UPDATE member_id=member_id;

    INSERT INTO loan_summary (member_id, total_paid, remaining_loan)
        VALUES (p_member_id,0,0)
    ON DUPLICATE KEY UPDATE member_id=member_id;

    SET v_remaining = p_amount;

    -- Handle fines
    IF p_type = 'fines' THEN
        SELECT COALESCE(SUM(fine_amount - paid_amount),0) INTO v_total_due
        FROM fines
        WHERE member_id = p_member_id
          AND status IN ('unpaid','partial');

        IF v_remaining > v_total_due THEN
            SET v_remaining = v_total_due;
        END IF;

        UPDATE fines
        SET paid_amount = LEAST(fine_amount, paid_amount + v_remaining),
            balance = GREATEST(fine_amount - (paid_amount + v_remaining),0),
            status = CASE
                        WHEN paid_amount + v_remaining >= fine_amount THEN 'paid'
                        ELSE 'partial'
                     END
        WHERE member_id = p_member_id
          AND status IN ('unpaid','partial');

        UPDATE fine_summary
        SET total_paid = total_paid + v_remaining,
            total_fine = (SELECT COALESCE(SUM(fine_amount),0) FROM fines WHERE member_id = p_member_id)
        WHERE member_id = p_member_id;

        UPDATE member_balances
        SET fines = fines + v_remaining,
            savings = savings + (p_amount - v_remaining)
        WHERE member_id = p_member_id;

    -- Handle loan payments ONLY (do not trigger on approval)
    ELSEIF p_type = 'loans' THEN
        SELECT COALESCE(SUM(total_amount - payment),0) INTO v_total_due
        FROM loans
        WHERE member_id = p_member_id
          AND status IN ('active','defaulted');

        IF v_remaining > v_total_due THEN
            SET v_remaining = v_total_due;
        END IF;

        -- Apply payment in order of oldest loans first
        UPDATE loans l
        JOIN (
            SELECT id, total_amount, payment
            FROM loans
            WHERE member_id = p_member_id
              AND status IN ('active','defaulted')
            ORDER BY issue_date ASC
        ) AS t ON l.id = t.id
        SET l.payment = LEAST(l.total_amount, l.payment + v_remaining),
            l.status = CASE
                           WHEN l.payment + v_remaining >= l.total_amount THEN 'cleared'
                           ELSE l.status
                       END
        WHERE l.member_id = p_member_id;

        UPDATE loan_summary
        SET total_paid = total_paid + v_remaining,
            remaining_loan = (SELECT COALESCE(SUM(total_amount - payment),0) 
                              FROM loans 
                              WHERE member_id = p_member_id 
                                AND status IN ('active','defaulted'))
        WHERE member_id = p_member_id;

        UPDATE member_balances
        SET loans = loans + v_remaining,
            savings = savings + (p_amount - v_remaining)
        WHERE member_id = p_member_id;

    -- Handle savings
    ELSEIF p_type = 'savings' THEN
        UPDATE member_balances
        SET savings = savings + p_amount
        WHERE member_id = p_member_id;

    -- Handle others
    ELSE
        UPDATE member_balances
        SET others = others + p_amount
        WHERE member_id = p_member_id;

    END IF;

END