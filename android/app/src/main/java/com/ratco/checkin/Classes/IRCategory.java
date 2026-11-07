package com.ratco.checkin.Classes;

import java.util.List;

public class IRCategory {
    public int category_id;
    public String category_name;

    public List<IRBrand> brands;

    public IRCategory(int category_id, String category_name) {
        this.category_id = category_id;
        this.category_name = category_name;
    }

}
