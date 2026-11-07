package com.ratco.checkin.Classes;

import java.util.List;

public class IRBrand {
    public int brand_id;
    public String brand_name;

    public List<IRIndex> indexes;

    public IRBrand(int brand_id, String brand_name) {
        this.brand_id = brand_id;
        this.brand_name = brand_name;
    }
}
