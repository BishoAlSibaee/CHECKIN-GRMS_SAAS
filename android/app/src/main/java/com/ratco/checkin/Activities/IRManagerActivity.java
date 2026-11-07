package com.ratco.checkin.Activities;

import static android.view.View.GONE;
import static android.view.View.VISIBLE;

import android.app.Activity;
import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.ratco.checkin.Adapters.BrandIndexAdapter;
import com.ratco.checkin.Adapters.CategoryBrandAdapter;
import com.ratco.checkin.Adapters.IRCategoryAdapter;
import com.ratco.checkin.Classes.IRBrand;
import com.ratco.checkin.Classes.IRCategory;
import com.ratco.checkin.Classes.IRIndex;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.GetIRCategoriesCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.ratco.checkin.R;
import java.util.ArrayList;
import java.util.List;

public class IRManagerActivity extends Activity {

    Activity act;
    DeviceBean device;
    com.ratco.checkin.Classes.IRManager manager;
    List<IRCategory> categories;
    public IRCategory selectedCategory;
    public IRBrand selectedBrand;
    public IRIndex selectedIndex;
    String token_t;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_irmanager);
        setActivity();
        getIRCategories();
    }

    void setActivity() {
        act = this;
        device = com.ratco.checkin.Classes.IRManager.irDevice;
        if (device == null) {
            new MessageDialog("ir device is null ","device is null",act);
            return ;
        }
        LinearLayout categoryCaptionLayout = findViewById(R.id.categoryCaptionLayout);
        LinearLayout brandCaptionLayout = findViewById(R.id.brandCaptionLayout);
        LinearLayout brandBodyLayout = findViewById(R.id.brandsBodyLayout);
        TextView selectedCategoryTv = findViewById(R.id.textView81);
        categoryCaptionLayout.setVisibility(GONE);
        TextView selectedBrandTV = findViewById(R.id.textView82);
        brandCaptionLayout.setVisibility(GONE);
        brandBodyLayout.setVisibility(GONE);
        RecyclerView categoriesRecycler = findViewById(R.id.categories_recycler);
        RecyclerView indexesRecycler = findViewById(R.id.indexes_recycler);
        categoryCaptionLayout.setOnClickListener(v->{
            TextView caption = findViewById(R.id.textView92);
            caption.setText(getResources().getText(R.string.selectCategory));
            selectedCategory = null;
            selectedBrand = null;
            selectedIndex = null;
            selectedCategoryTv.setText("");
            categoryCaptionLayout.setVisibility(GONE);
            selectedBrandTV.setText("");
            brandCaptionLayout.setVisibility(GONE);
            brandBodyLayout.setVisibility(GONE);
            indexesRecycler.setVisibility(GONE);
            categoriesRecycler.setVisibility(VISIBLE);
            showCategories(categories,token_t);
        });
        brandCaptionLayout.setOnClickListener(v->{
            TextView caption = findViewById(R.id.textView92);
            caption.setText(getResources().getText(R.string.selectBrand));
            selectedBrand = null;
            selectedIndex = null;
            selectedBrandTV.setText("");
            brandCaptionLayout.setVisibility(GONE);
            indexesRecycler.setVisibility(GONE);
            brandBodyLayout.setVisibility(VISIBLE);
            showBrands(selectedCategory,selectedCategory.brands,token_t);
        });
        EditText brandsSearch = findViewById(R.id.search);
        brandsSearch.addTextChangedListener(new TextWatcher() {
            @Override
            public void beforeTextChanged(CharSequence charSequence, int i, int i1, int i2) {

            }

            @Override
            public void onTextChanged(CharSequence charSequence, int i, int i1, int i2) {

            }

            @Override
            public void afterTextChanged(Editable editable) {
                if (selectedCategory.brands != null) {
                    String searchWord = editable.toString();
                    List<IRBrand> resultBrands = new ArrayList<>();
                    for (IRBrand br : selectedCategory.brands) {
                        if (br.brand_name.contains(searchWord)) {
                            resultBrands.add(br);
                        }
                    }
                    showBrands(selectedCategory,resultBrands,token_t);
                }
            }
        });
        manager = new com.ratco.checkin.Classes.IRManager();
    }

    void getIRCategories() {
        WaitDialog l = new WaitDialog(act);
        manager.getIRCategories(com.ratco.checkin.Classes.IRManager.irDevice, act, new GetIRCategoriesCallback() {
            @Override
            public void onSuccess(List<IRCategory> categories) {
                l.stop();
                showCategories(categories, com.ratco.checkin.Classes.IRManager.token);
            }

            @Override
            public void onError(String errorMessage) {
                l.stop();
                new MessageDialog(errorMessage,"error",act);
            }
        });
    }

    void showCategories(List<IRCategory> cats,String token) {
        RecyclerView categoriesRecycler = findViewById(R.id.categories_recycler);
        GridLayoutManager manager = new GridLayoutManager(this, 6);
        IRCategoryAdapter adapter = new IRCategoryAdapter(cats,this.manager,token);
        categoriesRecycler.setLayoutManager(manager);
        categoriesRecycler.setAdapter(adapter);
    }

    public void showBrands(IRCategory category,List<IRBrand> brands,String token) {
        TextView caption = findViewById(R.id.textView92);
        caption.setText(getResources().getText(R.string.selectBrand));
        // hide category recycler
        RecyclerView categoriesRecycler = findViewById(R.id.categories_recycler);
        categoriesRecycler.setVisibility(GONE);
        // show selected category
        TextView selectedCategoryTv = findViewById(R.id.textView81);
        LinearLayout categoryCaptionLayout = findViewById(R.id.categoryCaptionLayout);
        categoryCaptionLayout.setVisibility(VISIBLE);
        selectedCategoryTv.setText(category.category_name);
        // show brands recycler
        LinearLayout brandBodyLayout = findViewById(R.id.brandsBodyLayout);
        RecyclerView brandsRecycler = findViewById(R.id.brands_recycler);
        brandsRecycler.setVisibility(VISIBLE);
        brandBodyLayout.setVisibility(VISIBLE);
        GridLayoutManager manager = new GridLayoutManager(this, 6);
        CategoryBrandAdapter adapter = new CategoryBrandAdapter(brands,this.manager,token);
        brandsRecycler.setLayoutManager(manager);
        brandsRecycler.setAdapter(adapter);
    }

    public void showIndexes(IRBrand brand, List<IRIndex> indexes, String token) {
        TextView caption = findViewById(R.id.textView92);
        caption.setText(getResources().getText(R.string.selectRemote));
        // hide brands recycler
        LinearLayout brandBodyLayout = findViewById(R.id.brandsBodyLayout);
        brandBodyLayout.setVisibility(GONE);
        // show selected brand
        LinearLayout brandCaptionLayout = findViewById(R.id.brandCaptionLayout);
        brandCaptionLayout.setVisibility(VISIBLE);
        TextView selectedBrand = findViewById(R.id.textView82);
        selectedBrand.setText(brand.brand_name);
        // view indexes recycler
        RecyclerView indexesRecycler = findViewById(R.id.indexes_recycler);
        indexesRecycler.setVisibility(VISIBLE);
        GridLayoutManager manager = new GridLayoutManager(this, 6);
        BrandIndexAdapter adapter = new BrandIndexAdapter(indexes,this.manager,token);
        indexesRecycler.setLayoutManager(manager);
        indexesRecycler.setAdapter(adapter);
    }

}